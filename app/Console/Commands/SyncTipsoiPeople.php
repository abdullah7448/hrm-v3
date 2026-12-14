<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class SyncTipsoiPeople extends Command
{
    protected $signature = 'tipsoi:sync-people';
    protected $description = 'Match existing Tipsoi people with system users';

    public function handle()
    {
        $baseUrl  = config('services.tipsoi.base_url');
        $apiToken = config('services.tipsoi.api_token');

        $this->info("Fetching people data from Tipsoi API...");
        
        $response = Http::get("{$baseUrl}/people", [
            'api_token' => $apiToken
        ]);

        if ($response->failed()) {
            $this->error("Failed to connect to Tipsoi API! Check your API token.");
            return;
        }

        $people = $response->json();
        $matched = 0;
        $unmatched = 0;

        foreach ($people as $person) {
            $identifier = $person['identifier'] ?? null;
            $name       = $person['name'] ?? null;
            $rfid       = $person['rfid'] ?? null;

            // Exact matching only (identifier / emp_id / email). Fuzzy name or LIKE matching
            // could attach a person to the wrong employee — possibly in another company.
            $candidates = collect();
            if ($identifier) {
                $candidates = User::where('tipsoi_identifier', $identifier)
                    ->orWhere('emp_id', $identifier)
                    ->orWhere('email', $identifier)
                    ->limit(2)
                    ->get();
            }

            if ($candidates->count() > 1) {
                $this->warn("Ambiguous Tipsoi Person skipped: {$name} (Identifier: {$identifier}) matches several users.");
                $unmatched++;
                continue;
            }

            $user = $candidates->first();

            if ($user) {
                $user->update([
                    'tipsoi_identifier' => $identifier,
                    'rfid'               => $rfid
                ]);
                $matched++;
            } else {
                $this->warn("Unmatched Tipsoi Person: {$name} (Identifier: {$identifier})");
                $unmatched++;
            }
        }

        $this->info("Syncing Completed! Total Matched: {$matched}, Unmatched: {$unmatched}");
    }
}