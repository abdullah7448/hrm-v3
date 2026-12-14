<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\User;
use App\Support\SecureDocuments;
use Illuminate\Console\Command;

class MakeDocumentsPrivate extends Command
{
    protected $signature = 'documents:make-private';

    protected $description = 'Move employee and candidate personal documents from the public disk to private storage';

    public function handle(): int
    {
        $moved = 0;

        User::query()->chunkById(200, function ($users) use (&$moved) {
            foreach ($users as $user) {
                foreach (SecureDocuments::EMPLOYEE_FIELDS as $column) {
                    $moved += SecureDocuments::moveToPrivate($user->{$column}) ? 1 : 0;
                }
            }
        });

        Candidate::query()->chunkById(200, function ($candidates) use (&$moved) {
            foreach ($candidates as $candidate) {
                foreach (SecureDocuments::CANDIDATE_FIELDS as $column) {
                    $moved += SecureDocuments::moveToPrivate($candidate->{$column}) ? 1 : 0;
                }
            }
        });

        $this->info("Moved {$moved} document(s) to private storage.");

        return self::SUCCESS;
    }
}
