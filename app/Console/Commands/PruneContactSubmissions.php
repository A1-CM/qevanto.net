<?php

namespace App\Console\Commands;

use App\Models\ContactSubmission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('qevanto:prune-contact-submissions')]
#[Description('Delete contact submissions after the configured retention period')]
class PruneContactSubmissions extends Command
{
    public function handle(): int
    {
        $retentionDays = (int) config('qevanto.contact_submission_retention_days', 180);

        if ($retentionDays < 1) {
            $this->error('Contact submission retention must be at least one day.');

            return self::FAILURE;
        }

        $deleted = ContactSubmission::where('created_at', '<', now()->subDays($retentionDays))->delete();

        $this->info("Deleted {$deleted} contact submission(s) older than {$retentionDays} days.");

        return self::SUCCESS;
    }
}
