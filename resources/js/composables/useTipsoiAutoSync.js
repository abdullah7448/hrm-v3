import { onMounted, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const SYNC_INTERVAL_MS = 20000;
const INITIAL_DELAY_MS = 1500;

const lastAutoSyncedAt = ref(null);
const isAutoSyncRunning = ref(false);

let activeConsumers = 0;
let intervalId = null;
let initialTimerId = null;
let inFlight = false;
let lastTriggerTs = 0;

function isAttendanceRelatedPath(pathname) {
    // /company/attendance and /biometric handle 'tipsoi:synced' directly for minimal partial reloads
    return (
        pathname.startsWith('/dashboard') ||
        pathname.startsWith('/employees') ||
        pathname.startsWith('/my-attendance')
    );
}

async function runTipsoiAutoSync(force = false) {
    if (typeof window === 'undefined' || !window.axios) return;
    if (document.hidden && !force) return;
    if (inFlight) return;

    const now = Date.now();
    if (!force && now - lastTriggerTs < SYNC_INTERVAL_MS - 1000) {
        return;
    }

    inFlight = true;
    isAutoSyncRunning.value = true;
    lastTriggerTs = now;

    try {
        const res = await window.axios.post('/attendance/auto-sync-tipsoi');
        const data = res?.data || {};

        if (data.last_synced_at) {
            lastAutoSyncedAt.value = data.last_synced_at;
        }

        if (Number(data.changes || 0) > 0) {
            window.dispatchEvent(new CustomEvent('tipsoi:synced', { detail: data }));

            const pathname = window.location?.pathname || '';
            if (isAttendanceRelatedPath(pathname)) {
                router.reload({
                    preserveScroll: true,
                    preserveState: true,
                });
            }
        }
    } catch {
        // Silent fail so transient offline / auth expiry never interrupts the user
    } finally {
        inFlight = false;
        isAutoSyncRunning.value = false;
    }
}

function handleVisibilityChange() {
    if (!document.hidden && Date.now() - lastTriggerTs >= SYNC_INTERVAL_MS) {
        runTipsoiAutoSync(false);
    }
}

export function useTipsoiAutoSync() {
    onMounted(() => {
        activeConsumers++;
        if (activeConsumers === 1) {
            initialTimerId = setTimeout(() => runTipsoiAutoSync(false), INITIAL_DELAY_MS);
            intervalId = setInterval(() => runTipsoiAutoSync(false), SYNC_INTERVAL_MS);
            document.addEventListener('visibilitychange', handleVisibilityChange);
        }
    });

    onUnmounted(() => {
        activeConsumers = Math.max(0, activeConsumers - 1);
        if (activeConsumers === 0) {
            if (initialTimerId) {
                clearTimeout(initialTimerId);
                initialTimerId = null;
            }
            if (intervalId) {
                clearInterval(intervalId);
                intervalId = null;
            }
            document.removeEventListener('visibilitychange', handleVisibilityChange);
        }
    });

    return {
        lastAutoSyncedAt,
        isAutoSyncRunning,
        triggerNow: () => runTipsoiAutoSync(true),
    };
}
