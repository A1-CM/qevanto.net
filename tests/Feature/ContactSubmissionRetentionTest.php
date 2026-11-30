<?php

namespace Tests\Feature;

use App\Models\ContactSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSubmissionRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_command_deletes_only_submissions_older_than_the_configured_period(): void
    {
        config()->set('qevanto.contact_submission_retention_days', 30);
        $oldSubmission = ContactSubmission::create([
            'name' => 'Old inquiry',
            'email' => 'old@example.test',
            'message' => 'An expired request.',
        ]);
        $oldSubmission->forceFill(['created_at' => now()->subDays(31), 'updated_at' => now()->subDays(31)])->save();
        $recentSubmission = ContactSubmission::create([
            'name' => 'Recent inquiry',
            'email' => 'recent@example.test',
            'message' => 'A current request.',
        ]);
        $boundarySubmission = ContactSubmission::create([
            'name' => 'Boundary inquiry',
            'email' => 'boundary@example.test',
            'message' => 'Exactly 30 days old.',
        ]);
        $boundarySubmission->forceFill(['created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)])->save();

        $this->artisan('qevanto:prune-contact-submissions')
            ->expectsOutput('Deleted 1 contact submission(s) older than 30 days.')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('contact_submissions', ['id' => $oldSubmission->id]);
        $this->assertDatabaseHas('contact_submissions', ['id' => $recentSubmission->id]);
        $this->assertDatabaseHas('contact_submissions', ['id' => $boundarySubmission->id]);
    }

    public function test_prune_command_refuses_an_invalid_retention_period_without_deleting_submissions(): void
    {
        config()->set('qevanto.contact_submission_retention_days', 0);
        $submission = ContactSubmission::create([
            'name' => 'Preserved inquiry',
            'email' => 'preserved@example.test',
            'message' => 'Do not delete without a valid retention period.',
        ]);

        $this->artisan('qevanto:prune-contact-submissions')
            ->expectsOutput('Contact submission retention must be at least one day.')
            ->assertExitCode(1);

        $this->assertDatabaseHas('contact_submissions', ['id' => $submission->id]);
    }
}
