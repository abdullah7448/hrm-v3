#!/usr/bin/env node
/**
 * Zero-dependency Dual-Mode (ws:// AND wss:// on the same port!) RFC 6455 WebSocket + HTTP Server
 * Compatible with Timmy / AI-Face / EBKN / OEM Cloud WebSocket & HTTPS/TLS push terminals.
 *
 * Usage:
 *   npm run biometric-server
 */

import net from 'node:net';
import http from 'node:http';
import https from 'node:https';
import crypto from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');
const logFilePath = path.join(projectRoot, 'storage', 'logs', 'biometric-ws.log');
const certPath = path.join(projectRoot, 'storage', 'app', 'biometric-cert.pem');
const keyPath = path.join(projectRoot, 'storage', 'app', 'biometric-key.pem');

function loadEnvFile(filePath) {
    const env = {};
    if (!fs.existsSync(filePath)) return env;
    const content = fs.readFileSync(filePath, 'utf8');
    for (const rawLine of content.split(/\r?\n/)) {
        const line = rawLine.trim();
        if (!line || line.startsWith('#')) continue;
        const eqIdx = line.indexOf('=');
        if (eqIdx === -1) continue;
        const key = line.slice(0, eqIdx).trim();
        let val = line.slice(eqIdx + 1).trim();
        if ((val.startsWith('"') && val.endsWith('"')) || (val.startsWith("'") && val.endsWith("'"))) {
            val = val.slice(1, -1);
        }
        env[key] = val;
    }
    return env;
}

const fileEnv = loadEnvFile(path.join(projectRoot, '.env'));
const getEnv = (key, fallback = '') => process.env[key] ?? fileEnv[key] ?? fallback;

const WS_PORT = Number(getEnv('BIOMETRIC_WS_PORT', '7788')) || 7788;
const WS_HOST = getEnv('BIOMETRIC_WS_HOST', '0.0.0.0').trim() || '0.0.0.0';
const CONFIGURED_LARAVEL_URL = getEnv('BIOMETRIC_LARAVEL_URL', '').trim().replace(/\/+$/, '');
const CONFIGURED_APP_URL = getEnv('APP_URL', '').trim().replace(/\/+$/, '');
const APP_KEY = getEnv('APP_KEY', '').trim() || 'bluhrm-biometric';
const BIOMETRIC_SECRET = getEnv('BIOMETRIC_WS_SECRET', '').trim() || crypto.createHash('sha256').update(APP_KEY).digest('hex');

// ---- Security settings -------------------------------------------------------------------
// BIOMETRIC_ALLOWED_IPS: comma separated device IPs / IPv4 prefixes ("203.0.113.7,192.168.1.")
//   allowed to connect. Empty = any IP (not recommended on a public server).
// BIOMETRIC_DEVICE_TOKEN: if set, devices must connect with ?token=<value> in the server URL
//   (WebSocket) or send "token" in the JSON body (HTTP push).
const ALLOWED_IPS = getEnv('BIOMETRIC_ALLOWED_IPS', '').split(',').map((s) => s.trim()).filter(Boolean);
const DEVICE_TOKEN = getEnv('BIOMETRIC_DEVICE_TOKEN', '').trim();
const MAX_MESSAGE_BYTES = 1024 * 1024; // 1 MB per WS message / HTTP body

function isIpAllowed(ip) {
    if (!ALLOWED_IPS.length) return true;
    const clean = String(ip || '').replace(/^::ffff:/, '');
    if (clean === '127.0.0.1' || clean === '::1') return true;
    return ALLOWED_IPS.some((rule) => (rule.endsWith('.') || rule.endsWith(':')) ? clean.startsWith(rule) : clean === rule);
}

function tokenMatches(provided) {
    if (!DEVICE_TOKEN) return true;
    const a = Buffer.from(String(provided || ''));
    const b = Buffer.from(DEVICE_TOKEN);
    return a.length === b.length && crypto.timingSafeEqual(a, b);
}

let appUrlHostHeader = '';
try {
    if (CONFIGURED_APP_URL) {
        const parsedAppUrl = new URL(CONFIGURED_APP_URL);
        if (!['localhost', '127.0.0.1', '::1'].includes(parsedAppUrl.hostname.toLowerCase())) {
            appUrlHostHeader = parsedAppUrl.host;
        }
    }
} catch {
    // Ignore invalid APP_URL
}

const isNonLocalAppUrl = Boolean(appUrlHostHeader);

const LARAVEL_CANDIDATES = Array.from(new Set([
    CONFIGURED_LARAVEL_URL,
    isNonLocalAppUrl ? CONFIGURED_APP_URL : '',
    'http://127.0.0.1:8000',
    'http://127.0.0.1',
    !isNonLocalAppUrl ? CONFIGURED_APP_URL : '',
    'http://127.0.0.1/my-hrm/public',
    'http://localhost/my-hrm/public',
    'http://127.0.0.1/Root%20HRM/public',
    'http://localhost/Root%20HRM/public',
].filter(Boolean)));

let activeLaravelUrl = LARAVEL_CANDIDATES[0] || 'http://127.0.0.1:8000';

const WS_GUID = '258EAFA5-E914-47DA-95CA-C5AB0DC85B11';
const connectedDevices = new Map();
const peerIpByLocalPort = new Map();

function resolveRemoteIp(socket, headers = null) {
    if (socket?.remotePort && peerIpByLocalPort.has(socket.remotePort)) {
        return peerIpByLocalPort.get(socket.remotePort);
    }
    const rawIp = (socket?.remoteAddress || '').replace(/^::ffff:/, '');
    if ((rawIp === '127.0.0.1' || rawIp === '::1' || rawIp === '') && headers) {
        const xff = headers['x-forwarded-for'];
        if (xff) {
            return String(xff).split(',')[0].trim();
        }
        if (headers['x-real-ip']) {
            return String(headers['x-real-ip']).trim();
        }
    }
    return rawIp;
}

function nowCloudTime() {
    const d = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

function logLine(...parts) {
    const line = `[${nowCloudTime()}] ${parts.join(' ')}`;
    console.log(line);
    try {
        fs.mkdirSync(path.dirname(logFilePath), { recursive: true });
        fs.appendFileSync(logFilePath, line + '\n', 'utf8');
    } catch {
        // Ignore file log errors
    }
}

function getLanIps() {
    const ips = [];
    const nets = os.networkInterfaces();
    for (const iface of Object.values(nets)) {
        for (const info of iface || []) {
            if (info.family === 'IPv4' && !info.internal) {
                ips.push(info.address);
            }
        }
    }
    return ips;
}

function loadTlsCredentials() {
    const customCert = getEnv('BIOMETRIC_TLS_CERT', '');
    const customKey = getEnv('BIOMETRIC_TLS_KEY', '');
    const useCert = customCert || certPath;
    const useKey = customKey || keyPath;

    if (!fs.existsSync(useCert) || !fs.existsSync(useKey)) {
        const lanIp = getLanIps()[0] || '127.0.0.1';
        try {
            execFileSync('php', [path.join(__dirname, 'generate-biometric-cert.php'), lanIp], { stdio: 'ignore' });
        } catch (phpErr) {
            try {
                fs.mkdirSync(path.dirname(useCert), { recursive: true });
                execFileSync('openssl', [
                    'req', '-x509', '-newkey', 'rsa:2048', '-nodes',
                    '-keyout', useKey, '-out', useCert,
                    '-days', '3650', '-subj', `/CN=${lanIp}`,
                ], { stdio: 'ignore' });
            } catch (osslErr) {
                logLine('[TLS WARN] Could not auto-generate cert:', phpErr.message, '|', osslErr.message);
                return null;
            }
        }
    }

    if (fs.existsSync(useCert) && fs.existsSync(useKey)) {
        return {
            cert: fs.readFileSync(useCert),
            key: fs.readFileSync(useKey),
        };
    }
    return null;
}

function encodeWsFrame(opcode, payloadBuf) {
    const payload = Buffer.isBuffer(payloadBuf) ? payloadBuf : Buffer.from(String(payloadBuf), 'utf8');
    const len = payload.length;
    let header;

    if (len < 126) {
        header = Buffer.alloc(2);
        header[0] = 0x80 | (opcode & 0x0f);
        header[1] = len;
    } else if (len < 65536) {
        header = Buffer.alloc(4);
        header[0] = 0x80 | (opcode & 0x0f);
        header[1] = 126;
        header.writeUInt16BE(len, 2);
    } else {
        header = Buffer.alloc(10);
        header[0] = 0x80 | (opcode & 0x0f);
        header[1] = 127;
        header.writeBigUInt64BE(BigInt(len), 2);
    }

    return Buffer.concat([header, payload]);
}

function sendJson(socket, obj) {
    if (socket.destroyed) return;
    const text = JSON.stringify(obj);
    logLine('[WS SEND JSON]', text);
    socket.write(encodeWsFrame(0x1, text));
}

function sendXml(socket, xml) {
    if (socket.destroyed) return;
    logLine('[WS SEND XML]', xml.replace(/\r?\n/g, ' '));
    socket.write(encodeWsFrame(0x1, xml));
}

function xmlEscape(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function getXmlTag(xml, tagName) {
    const regex = new RegExp(`<${tagName}[^>]*>([\\s\\S]*?)<\\/${tagName}>`, 'i');
    const match = xml.match(regex);
    return match ? match[1].trim() : '';
}

function buildXmlPunchTime(xml) {
    const rawTime = getXmlTag(xml, 'Time') || getXmlTag(xml, 'DateTime');
    if (rawTime) {
        // F500/M50/Tipsoi P40 sends device local time like:
        // "2026-12-9-T18:51:24Z", "2026-12-09T18:50:12-T-Z", or "2026-12-09 18:50:12"
        const match = rawTime.match(/(\d{4})-(\d{1,2})-(\d{1,2})[-T\s]+(\d{1,2}):(\d{1,2}):(\d{1,2})/);
        if (match) {
            const pad = (n) => String(n).padStart(2, '0');
            return `${match[1]}-${pad(match[2])}-${pad(match[3])} ${pad(match[4])}:${pad(match[5])}:${pad(match[6])}`;
        }
    }

    const year = getXmlTag(xml, 'Year');
    const month = getXmlTag(xml, 'Month');
    const day = getXmlTag(xml, 'Day');
    const hour = getXmlTag(xml, 'Hour');
    const minute = getXmlTag(xml, 'Minute');
    const second = getXmlTag(xml, 'Second') || '00';
    if (year && month && day) {
        const pad = (n) => String(n).padStart(2, '0');
        return `${year}-${pad(month)}-${pad(day)} ${pad(hour || '0')}:${pad(minute || '0')}:${pad(second)}`;
    }

    return nowCloudTime();
}

async function handleXmlMessage(socket, meta, rawText) {
    const requestType = getXmlTag(rawText, 'Request');
    const eventType = getXmlTag(rawText, 'Event');
    const serialNo = getXmlTag(rawText, 'DeviceSerialNo') || getXmlTag(rawText, 'SerialNo') || getXmlTag(rawText, 'SN') || meta.sn || '';
    const cloudId = getXmlTag(rawText, 'CloudId') || getXmlTag(rawText, 'DeviceUID') || serialNo || meta.cloudid || '';
    const terminalType = getXmlTag(rawText, 'TerminalType');
    const productName = getXmlTag(rawText, 'ProductName');
    const transId = getXmlTag(rawText, 'TransID');
    const actionName = requestType || eventType;

    if (cloudId) meta.cloudid = cloudId;
    if (serialNo) meta.sn = serialNo;

    const deviceKey = meta.cloudid || meta.sn || meta.remoteIp;
    const transIdLine = transId ? `<TransID>${xmlEscape(transId)}</TransID>\r\n` : '';
    const snLine = (serialNo || cloudId) ? `<DeviceSerialNo>${xmlEscape(serialNo || cloudId)}</DeviceSerialNo>\r\n` : '';

    // 1. Register (Phase 1 Handshake)
    if (requestType.toLowerCase() === 'register') {
        const token = crypto.randomUUID();
        meta.token = token;
        logLine(`[XML REGISTER] product="${productName || terminalType}" cloudid=${meta.cloudid} sn=${meta.sn} ip=${meta.remoteIp}`);

        connectedDevices.set(deviceKey, {
            cloudid: meta.cloudid,
            sn: meta.sn,
            product: productName || terminalType,
            ip: meta.remoteIp,
            protocol: 'F500-XML',
            connectedAt: nowCloudTime(),
            lastSeen: nowCloudTime(),
        });

        await postToLaravel('/api/biometric/register', {
            cmd: 'reg',
            cloudid: meta.cloudid,
            sn: meta.sn,
            remote_ip: meta.remoteIp,
            devinfo: {
                modelname: productName || terminalType || 'F500',
                firmware: terminalType || 'XML-WS',
            },
        });

        sendXml(socket, `<?xml version="1.0"?>\r\n<Message>\r\n<Response>Register</Response>\r\n${snLine}<Token>${token}</Token>\r\n${transIdLine}<Result>OK</Result>\r\n</Message>`);
        return;
    }

    // 2. Login (Phase 2 Handshake)
    if (requestType.toLowerCase() === 'login') {
        logLine(`[XML LOGIN] cloudid=${meta.cloudid} sn=${meta.sn} ip=${meta.remoteIp}`);
        const existing = connectedDevices.get(deviceKey);
        if (existing) existing.lastSeen = nowCloudTime();

        await postToLaravel('/api/biometric/register', {
            cmd: 'reg',
            cloudid: meta.cloudid,
            sn: meta.sn,
            remote_ip: meta.remoteIp,
        });

        sendXml(socket, `<?xml version="1.0"?>\r\n<Message>\r\n<Response>Login</Response>\r\n${snLine}${transIdLine}<Result>OK</Result>\r\n</Message>`);
        return;
    }

    // 3. Real-Time Attendance Log (TimeLog_v2 / TimeLog / AttLog)
    if (/timelog|attlog|punch/i.test(eventType) || /timelog|attlog|punch/i.test(requestType)) {
        const enrollId = getXmlTag(rawText, 'UserID') || getXmlTag(rawText, 'UserNo') || getXmlTag(rawText, 'EnrollID');
        const punchTime = buildXmlPunchTime(rawText);
        const verifyMode = getXmlTag(rawText, 'Action') || getXmlTag(rawText, 'VerifyMode') || 'fingerprint';
        const inOutMode = getXmlTag(rawText, 'AttendStat') || getXmlTag(rawText, 'InOutMode') || 'auto';
        const logId = getXmlTag(rawText, 'LogID');

        logLine(`[XML PUNCH:${actionName}] cloudid=${meta.cloudid} enrollId=${enrollId} time=${punchTime} mode=${verifyMode} inout=${inOutMode}`);

        const existing = connectedDevices.get(deviceKey);
        if (existing) existing.lastSeen = nowCloudTime();

        if (enrollId) {
            const res = await postToLaravel('/api/biometric/punch', {
                cmd: 'sendlog',
                cloudid: meta.cloudid,
                sn: meta.sn,
                remote_ip: meta.remoteIp,
                record: [{
                    enrollid: enrollId,
                    time: punchTime,
                    mode: verifyMode,
                    inout: inOutMode,
                    log_id: logId,
                }],
            });

            if (res.json?.summary) {
                const s = res.json.summary;
                logLine(`        -> Auto-Synced! Processed=${s.processed} Duplicates=${s.duplicates} Unmatched=${s.unmatched}`);
            }
        }

        sendXml(socket, `<?xml version="1.0"?>\r\n<Message>\r\n<Response>${xmlEscape(actionName)}</Response>\r\n${snLine}${transIdLine}<Result>OK</Result>\r\n</Message>`);
        return;
    }

    // 4. KeepAlive & any other XML Event / Request
    if (actionName) {
        const existing = connectedDevices.get(deviceKey);
        if (existing) existing.lastSeen = nowCloudTime();
        sendXml(socket, `<?xml version="1.0"?>\r\n<Message>\r\n<Response>${xmlEscape(actionName)}</Response>\r\n${snLine}${transIdLine}<Result>OK</Result>\r\n</Message>`);
    }
}

function buildLoopbackHeaders(base, extraHeaders = {}) {
    const headers = { ...extraHeaders };
    if (appUrlHostHeader && /^http:\/\/127\.0\.0\.1(?::80)?$/i.test(base)) {
        headers['Host'] = appUrlHostHeader;
        if (CONFIGURED_APP_URL.toLowerCase().startsWith('https://')) {
            headers['X-Forwarded-Proto'] = 'https';
        }
    }
    return headers;
}

async function fetchFollowPost(initialUrl, options, maxRedirects = 3) {
    let currentUrl = initialUrl;
    let currentHeaders = { ...(options.headers || {}) };

    for (let hop = 0; hop <= maxRedirects; hop++) {
        const res = await fetch(currentUrl, {
            ...options,
            headers: currentHeaders,
            redirect: 'manual',
        });

        if ([301, 302, 303, 307, 308].includes(res.status)) {
            const loc = res.headers.get('location');
            if (!loc) return res;
            const nextUrl = new URL(loc, currentUrl);
            const prevUrl = new URL(currentUrl);
            // Only follow redirects on the same host (e.g. http -> https). Never send the
            // X-BIOMETRIC-SECRET to a different host.
            if (nextUrl.hostname !== prevUrl.hostname) {
                logLine('[Redirect blocked]', `${prevUrl.origin} -> ${nextUrl.origin}`);
                return res;
            }
            currentUrl = nextUrl.toString();
            delete currentHeaders['Host'];
            continue;
        }

        return res;
    }

    // Too many redirects: give up instead of making one more unchecked request.
    throw new Error('Too many redirects');
}

async function detectReachableLaravelUrl() {
    for (const base of LARAVEL_CANDIDATES) {
        try {
            const res = await fetchFollowPost(`${base}/up`, {
                method: 'GET',
                headers: buildLoopbackHeaders(base, { 'Accept': 'text/html,application/json' }),
            });
            if (res.ok) {
                activeLaravelUrl = base;
                return base;
            }
        } catch {
            // try next candidate
        }
    }
    return activeLaravelUrl;
}

async function postToLaravel(endpoint, payload) {
    const tryOrder = [activeLaravelUrl, ...LARAVEL_CANDIDATES.filter((u) => u !== activeLaravelUrl)];
    let lastFailure = null;

    for (const base of tryOrder) {
        const url = `${base}${endpoint}`;
        try {
            const res = await fetchFollowPost(url, {
                method: 'POST',
                headers: buildLoopbackHeaders(base, {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-BIOMETRIC-SECRET': BIOMETRIC_SECRET,
                }),
                body: JSON.stringify(payload),
            });
            const text = await res.text();
            let json = null;
            try {
                json = JSON.parse(text);
            } catch {
                // Non-JSON response
            }

            if (res.ok && json && typeof json === 'object') {
                activeLaravelUrl = base;
                return { ok: true, status: res.status, json, text };
            }

            lastFailure = { status: res.status, url, text, json };

            // 401 means we reached Laravel BiometricWebhookController, but secret mismatched
            if (res.status === 401 && json && json.message) {
                logLine(`[Laravel 401 Unauthorized]`, url, json.message, '(Check APP_KEY / BIOMETRIC_WS_SECRET & php artisan config:clear)');
                return { ok: false, status: res.status, json, text };
            }
        } catch (err) {
            lastFailure = { status: 0, url, text: err.message, json: null };
        }
    }

    if (lastFailure) {
        logLine(`[Laravel Error ${lastFailure.status}]`, lastFailure.url, String(lastFailure.text || '').slice(0, 300));
    } else {
        logLine('[Laravel Unreachable]', `Tried: ${tryOrder.join(', ')}`);
    }
    return { ok: false, status: lastFailure?.status || 0, json: lastFailure?.json || null, error: 'Laravel unreachable' };
}

async function handleDeviceMessage(socket, meta, rawText) {
    const trimmed = String(rawText || '').trim();
    logLine(`[WS RECV ${meta.remoteIp}]`, trimmed.slice(0, 1000));

    // Handle F500 / M50 / Tipsoi Prompt P40 XML WebSocket protocol
    if (trimmed.startsWith('<')) {
        await handleXmlMessage(socket, meta, trimmed);
        return;
    }

    let data;
    try {
        data = JSON.parse(trimmed);
    } catch {
        logLine(`[${meta.remoteIp}] Unrecognized WS message`);
        return;
    }

    const cmd = String(data.cmd || data.ret || data.type || '').toLowerCase();
    const cloudid = String(data.cloudid || data.cloud_id || data.deviceid || data.devid || meta.cloudid || '').trim();
    const sn = String(data.sn || data.serial || data.cpusn || meta.sn || '').trim();

    if (cloudid) meta.cloudid = cloudid;
    if (sn) meta.sn = sn;

    const deviceKey = meta.cloudid || meta.sn || meta.remoteIp;

    if (cmd === 'reg' || cmd === 'register' || cmd === 'login') {
        logLine(`[REG] Device registered: cloudid=${meta.cloudid || '-'} sn=${meta.sn || '-'} ip=${meta.remoteIp}`);
        connectedDevices.set(deviceKey, {
            cloudid: meta.cloudid,
            sn: meta.sn,
            ip: meta.remoteIp,
            connectedAt: nowCloudTime(),
            lastSeen: nowCloudTime(),
        });

        const res = await postToLaravel('/api/biometric/register', {
            ...data,
            cloudid: meta.cloudid || undefined,
            sn: meta.sn || undefined,
            remote_ip: meta.remoteIp,
        });

        sendJson(socket, {
            ret: data.cmd || 'reg',
            result: true,
            cloudtime: res.json?.cloudtime || nowCloudTime(),
            nosenduser: true,
        });
        return;
    }

    if (
        ['sendlog', 'rtlog', 'attlog', 'log', 'sendrecord', 'pushlog'].includes(cmd) ||
        Array.isArray(data.record) ||
        Array.isArray(data.records) ||
        data.enrollid !== undefined ||
        data.enroll_id !== undefined
    ) {
        const count = Array.isArray(data.record)
            ? data.record.length
            : (Array.isArray(data.records) ? data.records.length : (Number(data.count) || 1));
        logLine(`[PUNCH:${cmd || 'raw'}] from cloudid=${meta.cloudid || '-'} sn=${meta.sn || '-'} records=${count}`);

        const existing = connectedDevices.get(deviceKey);
        if (existing) existing.lastSeen = nowCloudTime();

        const res = await postToLaravel('/api/biometric/punch', {
            ...data,
            cloudid: meta.cloudid || data.cloudid || undefined,
            sn: meta.sn || data.sn || undefined,
            remote_ip: meta.remoteIp,
        });

        if (res.json?.summary) {
            const s = res.json.summary;
            logLine(`        -> Auto-Synced! Processed=${s.processed} Duplicates=${s.duplicates} Unmatched=${s.unmatched}`);
        }

        // Only acknowledge when Laravel stored the punches; otherwise the device keeps them and retries.
        sendJson(socket, {
            ret: data.cmd || 'sendlog',
            result: Boolean(res.ok),
            count: count,
            logindex: data.logindex ?? 0,
            cloudtime: res.json?.cloudtime || nowCloudTime(),
            access: 1,
        });
        return;
    }

    if (cmd) {
        sendJson(socket, {
            ret: data.cmd || cmd,
            result: true,
            cloudtime: nowCloudTime(),
        });
    }
}

function handleHttpRequest(req, res) {
    const remoteIp = resolveRemoteIp(req.socket, req.headers);
    const isLoopback = remoteIp === '127.0.0.1' || remoteIp === '::1';

    if (!isIpAllowed(remoteIp)) {
        logLine(`[HTTP REJECTED] ${remoteIp} not in BIOMETRIC_ALLOWED_IPS`);
        res.writeHead(403, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({ status: false, message: 'Forbidden' }));
        return;
    }

    const chunks = [];
    let received = 0;
    req.on('data', (c) => {
        received += c.length;
        if (received > MAX_MESSAGE_BYTES) {
            logLine(`[HTTP REJECTED] ${remoteIp} body larger than ${MAX_MESSAGE_BYTES} bytes`);
            res.writeHead(413);
            res.end();
            req.destroy();
            return;
        }
        chunks.push(c);
    });
    req.on('end', async () => {
        if (res.writableEnded) return;
        const rawBody = Buffer.concat(chunks).toString('utf8');

        if (!isLoopback) {
            logLine(`[HTTP ${req.method}] ${remoteIp} ${req.url} body=${rawBody.slice(0, 500)}`);
        }

        if (req.method === 'POST' && rawBody.trim()) {
            try {
                const parsed = JSON.parse(rawBody);
                if (!tokenMatches(parsed.token)) {
                    logLine(`[HTTP REJECTED] ${remoteIp} invalid device token`);
                    res.writeHead(401, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ result: false, message: 'Unauthorized device' }));
                    return;
                }
                delete parsed.token;
                const cmd = String(parsed.cmd || '').toLowerCase();
                if (cmd === 'reg') {
                    const lr = await postToLaravel('/api/biometric/register', { ...parsed, remote_ip: remoteIp });
                    res.writeHead(200, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ ret: 'reg', result: Boolean(lr.ok), cloudtime: lr.json?.cloudtime || nowCloudTime(), nosenduser: true }));
                    return;
                }
                const lr = await postToLaravel('/api/biometric/punch', { ...parsed, remote_ip: remoteIp });
                res.writeHead(200, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ ret: parsed.cmd || 'sendlog', result: Boolean(lr.ok), cloudtime: lr.json?.cloudtime || nowCloudTime(), summary: lr.json?.summary }));
                return;
            } catch {
                // Not JSON: fall through to the status response
            }
        }

        // Public status: no device IDs / IPs (those would help someone forge punches).
        const status = {
            status: 'running',
            service: 'BluHRM Biometric Dual-Mode (ws + wss) Server',
            tls_enabled: Boolean(tlsCreds),
            connected_devices_count: connectedDevices.size,
            time: nowCloudTime(),
        };
        if (isLoopback) {
            status.port = WS_PORT;
            status.laravel_url = activeLaravelUrl;
            status.connected_devices = Array.from(connectedDevices.values());
        }

        res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(status, null, 2));
    });
}

function handleWsUpgrade(req, socket, head) {
    const remoteIp = resolveRemoteIp(req.socket, req.headers);
    const isTls = Boolean(req.socket.encrypted);
    logLine(`[${isTls ? 'WSS' : 'WS'} UPGRADE] ${remoteIp} url=${String(req.url || '/').replace(/token=[^&]*/i, 'token=***')}`);

    let upgradeToken = '';
    try {
        upgradeToken = new URL(req.url || '/', 'http://localhost').searchParams.get('token') || '';
    } catch {
        // ignore
    }
    if (!isIpAllowed(remoteIp) || !tokenMatches(upgradeToken)) {
        logLine(`[WS REJECTED] ${remoteIp} (${!isIpAllowed(remoteIp) ? 'IP not allowed' : 'invalid device token'})`);
        socket.write('HTTP/1.1 403 Forbidden\r\n\r\n');
        socket.destroy();
        return;
    }

    socket.setNoDelay(true);
    socket.setKeepAlive(true, 15000);

    const key = req.headers['sec-websocket-key'];
    if (!key) {
        socket.write('HTTP/1.1 400 Bad Request\r\n\r\n');
        socket.destroy();
        return;
    }

    const acceptKey = crypto.createHash('sha1').update(key + WS_GUID).digest('base64');
    const responseHeaders = [
        'HTTP/1.1 101 Switching Protocols',
        'Upgrade: websocket',
        'Connection: Upgrade',
        `Sec-WebSocket-Accept: ${acceptKey}`,
    ];

    const requestedProto = req.headers['sec-websocket-protocol'];
    if (requestedProto) {
        const firstProto = String(requestedProto).split(',')[0].trim();
        if (firstProto) {
            responseHeaders.push(`Sec-WebSocket-Protocol: ${firstProto}`);
        }
    }

    socket.write(responseHeaders.join('\r\n') + '\r\n\r\n');

    let initialCloudId = '';
    let initialSn = '';
    try {
        const parsedReqUrl = new URL(req.url || '/', 'http://localhost');
        initialSn = (parsedReqUrl.searchParams.get('sn') || parsedReqUrl.searchParams.get('serial') || '').trim();
        initialCloudId = (
            parsedReqUrl.searchParams.get('cloudid') ||
            parsedReqUrl.searchParams.get('cloud_id') ||
            parsedReqUrl.searchParams.get('dev_id') ||
            parsedReqUrl.searchParams.get('device_id') ||
            initialSn
        ).trim();
    } catch {
        // Ignore malformed URL
    }

    const meta = { remoteIp, cloudid: initialCloudId, sn: initialSn };

    const pingInterval = setInterval(() => {
        if (!socket.destroyed) {
            socket.write(encodeWsFrame(0x9, Buffer.alloc(0)));
        }
    }, 30000);

    let buffer = head && head.length ? Buffer.from(head) : Buffer.alloc(0);
    let fragmentedChunks = [];

    const processBuffer = () => {
        while (buffer.length >= 2) {
            const firstByte = buffer[0];
            const secondByte = buffer[1];
            const fin = (firstByte & 0x80) !== 0;
            const opcode = firstByte & 0x0f;
            const masked = (secondByte & 0x80) !== 0;
            let payloadLen = secondByte & 0x7f;
            let offset = 2;

            if (payloadLen === 126) {
                if (buffer.length < 4) return;
                payloadLen = buffer.readUInt16BE(2);
                offset = 4;
            } else if (payloadLen === 127) {
                if (buffer.length < 10) return;
                payloadLen = Number(buffer.readBigUInt64BE(2));
                offset = 10;
            }

            if (payloadLen > MAX_MESSAGE_BYTES) {
                logLine(`[WS REJECTED] ${meta.remoteIp} frame of ${payloadLen} bytes exceeds limit`);
                socket.destroy();
                return;
            }

            const maskLen = masked ? 4 : 0;
            if (buffer.length < offset + maskLen + payloadLen) return;

            const maskKey = masked ? buffer.subarray(offset, offset + 4) : null;
            const payloadStart = offset + maskLen;
            const payload = Buffer.from(buffer.subarray(payloadStart, payloadStart + payloadLen));
            buffer = buffer.subarray(payloadStart + payloadLen);

            if (masked && maskKey) {
                for (let i = 0; i < payload.length; i++) {
                    payload[i] ^= maskKey[i % 4];
                }
            }

            if (opcode === 0x8) {
                logLine(`[WS CLOSE FRAME] from ${meta.remoteIp}`);
                socket.end(encodeWsFrame(0x8, Buffer.alloc(0)));
                return;
            } else if (opcode === 0x9) {
                socket.write(encodeWsFrame(0xA, payload));
            } else if (opcode === 0xA) {
                // Pong
            } else if (opcode === 0x1 || opcode === 0x2 || opcode === 0x0) {
                fragmentedChunks.push(payload);
                if (fragmentedChunks.reduce((n, b) => n + b.length, 0) > MAX_MESSAGE_BYTES) {
                    logLine(`[WS REJECTED] ${meta.remoteIp} fragmented message exceeds limit`);
                    socket.destroy();
                    return;
                }
                if (fin) {
                    const fullText = Buffer.concat(fragmentedChunks).toString('utf8');
                    fragmentedChunks = [];
                    handleDeviceMessage(socket, meta, fullText).catch((err) => {
                        logLine('[Handler Error]', err.message);
                    });
                }
            }
        }
    };

    if (buffer.length) processBuffer();

    socket.on('data', (chunk) => {
        buffer = Buffer.concat([buffer, chunk]);
        if (buffer.length > MAX_MESSAGE_BYTES + 16) {
            logLine(`[WS REJECTED] ${meta.remoteIp} buffered data exceeds limit`);
            socket.destroy();
            return;
        }
        processBuffer();
    });

    socket.on('close', () => {
        clearInterval(pingInterval);
        const deviceKey = meta.cloudid || meta.sn || meta.remoteIp;
        logLine(`[WS CLOSED] ${deviceKey}`);
        connectedDevices.delete(deviceKey);
        if (meta.cloudid || meta.sn) {
            postToLaravel('/api/biometric/offline', {
                cloudid: meta.cloudid || undefined,
                sn: meta.sn || undefined,
            }).catch(() => {});
        }
    });

    socket.on('error', (err) => {
        clearInterval(pingInterval);
        logLine(`[WS ERROR] ${meta.remoteIp}:`, err.message);
    });
}

const tlsCreds = loadTlsCredentials();

const httpServer = http.createServer(handleHttpRequest);
httpServer.on('upgrade', handleWsUpgrade);
httpServer.on('clientError', (err, socket) => {
    const remoteIp = (socket.remoteAddress || '').replace(/^::ffff:/, '');
    logLine(`[HTTP CLIENT ERROR] ${remoteIp} code=${err.code} msg=${err.message}`);
    if (socket.writable) socket.end('HTTP/1.1 400 Bad Request\r\n\r\n');
});

let httpsServer = null;
if (tlsCreds) {
    try {
        httpsServer = https.createServer({
            key: tlsCreds.key,
            cert: tlsCreds.cert,
            minVersion: 'TLSv1',
            ciphers: 'DEFAULT:@SECLEVEL=0',
        }, handleHttpRequest);
    } catch {
        httpsServer = https.createServer({
            key: tlsCreds.key,
            cert: tlsCreds.cert,
            minVersion: 'TLSv1',
        }, handleHttpRequest);
    }
    httpsServer.on('upgrade', handleWsUpgrade);
    httpsServer.on('tlsClientError', (err, tlsSocket) => {
        const remoteIp = (tlsSocket?.remoteAddress || '').replace(/^::ffff:/, '');
        logLine(`[TLS ERROR] ${remoteIp} ${err.message}`);
    });
    httpsServer.on('clientError', (err, socket) => {
        const remoteIp = (socket.remoteAddress || '').replace(/^::ffff:/, '');
        logLine(`[HTTPS CLIENT ERROR] ${remoteIp} code=${err.code} msg=${err.message}`);
        if (socket.writable) socket.end('HTTP/1.1 400 Bad Request\r\n\r\n');
    });
}

// Start internal HTTP & HTTPS servers on ephemeral loopback ports, then multiplex on WS_PORT
let internalHttpPort = 0;
let internalHttpsPort = 0;

function startMultiplexer() {
    const tcpServer = net.createServer((clientSocket) => {
        const realRemoteIp = (clientSocket.remoteAddress || '').replace(/^::ffff:/, '');
        clientSocket.setNoDelay(true);
        clientSocket.setKeepAlive(true, 15000);

        clientSocket.once('data', (firstChunk) => {
            // Pause incoming WAN packets while connecting internal loopback socket so no fragmented packets are dropped
            clientSocket.pause();
            const isTlsHandshake = firstChunk.length > 0 && firstChunk[0] === 0x16;
            const targetPort = (isTlsHandshake && internalHttpsPort) ? internalHttpsPort : internalHttpPort;

            const upstream = net.connect({ host: '127.0.0.1', port: targetPort }, () => {
                upstream.setNoDelay(true);
                peerIpByLocalPort.set(upstream.localPort, realRemoteIp);
                upstream.write(firstChunk);
                clientSocket.pipe(upstream);
                upstream.pipe(clientSocket);
                clientSocket.resume();
            });

            const cleanup = () => {
                if (upstream.localPort) peerIpByLocalPort.delete(upstream.localPort);
            };
            upstream.on('close', cleanup);
            upstream.on('error', () => {
                cleanup();
                clientSocket.destroy();
            });
            clientSocket.on('error', () => {
                cleanup();
                upstream.destroy();
            });
        });

        clientSocket.on('error', (err) => {
            logLine(`[TCP ERROR] ${realRemoteIp} ${err.message}`);
        });
    });

    tcpServer.listen(WS_PORT, WS_HOST, async () => {
        const detectedUrl = await detectReachableLaravelUrl();
        const lanIps = getLanIps();
        logLine('=======================================================');
        logLine('  BluHRM Biometric Auto-Sync Server (ws:// + wss://)');
        logLine(`  Listening Port : ${WS_PORT}`);
        logLine(`  Device IPs     : ${ALLOWED_IPS.length ? ALLOWED_IPS.join(', ') : 'ANY (set BIOMETRIC_ALLOWED_IPS!)'}`);
        logLine(`  Device token   : ${DEVICE_TOKEN ? 'required' : 'not required (set BIOMETRIC_DEVICE_TOKEN)'}`);
        logLine(`  TLS (wss://)   : ${httpsServer ? 'ENABLED' : 'DISABLED'}`);
        logLine(`  Laravel Target : ${detectedUrl}`);
        logLine(`  Log File       : ${logFilePath}`);
        for (const ip of lanIps) {
            logLine(`  Device URL     : ws://${ip}:${WS_PORT}  (or wss://${ip}:${WS_PORT})`);
        }
        logLine('=======================================================');
    });
}

httpServer.listen(0, '127.0.0.1', () => {
    internalHttpPort = httpServer.address().port;
    if (httpsServer) {
        httpsServer.listen(0, '127.0.0.1', () => {
            internalHttpsPort = httpsServer.address().port;
            startMultiplexer();
        });
    } else {
        startMultiplexer();
    }
});
