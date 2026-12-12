<?php

namespace App\Console\Commands;

use App\Services\TipsoiSyncService;
use Illuminate\Console\Command;

class SyncTipsoiAttendance extends Command
{
    // Optional --date parameter rakha holo jate chaile nirdishto diner log force-sync kora jay
    protected $signature = 'tipsoi:sync-attendance {--date= : Optional YYYY-MM-DD date to force resync}';
    protected $description = 'Fetch attendance logs from Tipsoi API V2.4 using tipsoi_identifier mapping and update late/present/check_out dynamically';

    public function handle(TipsoiSyncService $tipsoiSync): int
    {
        $forcedDate = $this->option('date') ? (string) $this->option('date') : null;
        $result = $tipsoiSync->sync($forcedDate, 30, false);

        if (! ($result['status'] ?? false)) {
            $this->error((string) ($result['message'] ?? 'Tipsoi sync failed.'));
            return 1;
        }

        $this->info((string) ($result['message'] ?? 'Tipsoi attendance synced successfully.'));
        return 0;
    }
}
