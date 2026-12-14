<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BiometricAttendanceService;
use Illuminate\Http\Request;

class BiometricWebhookController extends Controller
{
    public function __construct(
        protected BiometricAttendanceService $service
    ) {}

    /**
     * Device/bridge endpoints accept the secret only in the X-BIOMETRIC-SECRET header.
     * The cron endpoint additionally accepts ?secret= because simple cPanel cron jobs can only call a URL.
     */
    protected function verifySecret(Request $request, bool $allowQueryOrBody = false): void
    {
        $provided = (string) ($request->header('X-BIOMETRIC-SECRET')
            ?: ($allowQueryOrBody ? $request->input('secret', '') : ''));
        $expected = BiometricAttendanceService::expectedSecret();

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            abort(response()->json([
                'status' => false,
                'message' => 'Unauthorized biometric bridge request.',
            ], 401));
        }
    }

    public function register(Request $request)
    {
        $this->verifySecret($request);

        $remoteIp = $request->input('remote_ip') ?: $request->ip();
        $result = $this->service->handleDeviceRegister($request->all(), $remoteIp);

        return response()->json([
            'status' => true,
            'ret' => 'reg',
            'result' => true,
            'cloudtime' => $result['cloudtime'],
            'nosenduser' => true,
            'device' => $result,
        ]);
    }

    public function offline(Request $request)
    {
        $this->verifySecret($request);

        $this->service->handleDeviceOffline(
            $request->input('cloudid') ?? $request->input('cloud_id'),
            $request->input('sn')
        );

        return response()->json(['status' => true]);
    }

    public function punch(Request $request)
    {
        $this->verifySecret($request);

        $remoteIp = $request->input('remote_ip') ?: $request->ip();
        $result = $this->service->handlePunchRecords($request->all(), $remoteIp);

        return response()->json([
            'status' => true,
            'ret' => 'sendlog',
            'result' => true,
            'count' => $result['count'],
            'logindex' => $request->input('logindex', 0),
            'cloudtime' => $result['cloudtime'],
            'access' => 1,
            'summary' => $result,
        ]);
    }

    /**
     * Secret-protected HTTP cron trigger for 24/7 Tipsoi auto-sync (cPanel Cron / external cron).
     */
    public function cronTipsoiSync(Request $request, \App\Services\TipsoiSyncService $tipsoiSync)
    {
        $this->verifySecret($request, true);

        $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $forcedDate = $request->filled('date') ? (string) $request->input('date') : null;
        $result = $tipsoiSync->sync($forcedDate, 25, true);

        return response()->json($result, ($result['status'] ?? false) ? 200 : 500);
    }
}
