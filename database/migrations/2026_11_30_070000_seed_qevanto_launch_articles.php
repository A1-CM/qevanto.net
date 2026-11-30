<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Install the first public Qevanto field notes with the application schema.
     */
    public function up(): void
    {
        $articles = [
            [
                'title' => 'What an AgentOps inventory should capture',
                'slug' => 'what-an-agentops-inventory-should-capture',
                'excerpt' => 'A useful agent inventory gives a team enough context to understand purpose, ownership, change, and relationships without pretending to run the system.',
                'category' => 'AgentOps practice',
                'tags' => ['AgentOps', 'Inventory', 'Governance'],
                'meta_title' => 'What an AgentOps inventory should capture | Qevanto',
                'meta_description' => 'Learn which agent profile details help teams review purpose, owners, configuration history, and workflow relationships.',
                'published_at' => '2026-02-18 09:00:00',
                'body' => <<<'ARTICLE'
An agent inventory is useful when it answers practical questions: what is this agent responsible for, who owns its configuration, where is it used, and what changed since the last review? A list of names alone cannot answer those questions.

Start with a stable profile. Record the agent's purpose, capabilities, category, current status, and accountable workspace owner. Keep model and tool references as descriptive metadata. Store configuration notes or a reference to the source of truth, and create a version record when the team changes something important.

Connect the profile to workflow definitions and recorded evaluations. That makes it possible to see where an agent is assigned and which evidence relates to a particular version. Preserve the source of that evidence: a result may have been entered by a teammate or imported from another system.

Finally, make gaps visible. An unknown owner or missing configuration reference is a useful follow-up, not a reason to invent a value. A well-maintained inventory gives people a reliable starting point while leaving execution and technical configuration in the systems that own them.
ARTICLE,
            ],
            [
                'title' => 'Version history as a team conversation',
                'slug' => 'version-history-as-a-team-conversation',
                'excerpt' => 'Version numbers are more useful when each change also carries a person, a date, and a short explanation of the decision.',
                'category' => 'Team practice',
                'tags' => ['Versioning', 'Change history', 'Teams'],
                'meta_title' => 'Version history as a team conversation | Qevanto',
                'meta_description' => 'A practical approach to recording agent and workflow changes with ownership, context, and reviewable history.',
                'published_at' => '2026-04-09 09:00:00',
                'body' => <<<'ARTICLE'
A version number says that something changed. It rarely explains why. When an agent profile or workflow definition changes, the useful record includes the person who made the update, when it happened, and a concise reason that a teammate can understand later.

Keep each version connected to a clear snapshot or summary of the configuration your team manages. For workflows, capture the stages, tasks, assignments, dependencies, and completion conditions that were current at that point. Avoid copying secrets into notes; link to an approved secret store or configuration system instead.

Change notes work best when they describe intent and impact. “Added a source review step because unsupported claims were difficult to trace” gives reviewers more context than “updated workflow.” The note is not a guarantee that an outcome improved. It is a traceable account of the team's decision.

When execution evidence or an evaluation result is later attached, link it to the relevant version. That makes comparisons more meaningful while keeping the distinction between a configuration change and a measured result clear.
ARTICLE,
            ],
            [
                'title' => 'Design workflows people can inspect',
                'slug' => 'design-workflows-people-can-inspect',
                'excerpt' => 'A reviewable workflow explains its stages, handoffs, dependencies, owners, and completion conditions before anyone interprets a run.',
                'category' => 'Workflow design',
                'tags' => ['Workflows', 'Dependencies', 'Review'],
                'meta_title' => 'Design workflows people can inspect | Qevanto',
                'meta_description' => 'Make workflow definitions easier to review by documenting stages, task owners, dependencies, and completion conditions.',
                'published_at' => '2026-06-24 09:00:00',
                'body' => <<<'ARTICLE'
Teams often understand a workflow only after something goes wrong. A written definition can make the intended path easier to review beforehand, especially when work crosses several tasks, agents, or people.

Give each stage a name that describes its purpose. Break the stage into tasks with a clear owner or assigned agent, and explain what must be true before a task is considered complete. When a task depends on earlier work, record that dependency explicitly so reviewers can see the intended order.

Conditional paths need particular care. Describe the condition in plain language and make clear who or what determines that it has been met. If the rule is not yet decided, record the open question rather than implying that the workflow is fully specified.

An inspectable workflow is documentation, not execution. Keep actual task statuses and outcomes in an execution record with a manual or imported source label. This lets a team compare the intended design with the evidence it has without suggesting that the documentation system performed the work.
ARTICLE,
            ],
            [
                'title' => 'A practical evaluation record: cases, criteria, evidence',
                'slug' => 'a-practical-evaluation-record-cases-criteria-evidence',
                'excerpt' => 'Reusable cases and explicit criteria help reviewers explain an evaluation result and compare it with the evidence available.',
                'category' => 'Evaluation',
                'tags' => ['Evaluation', 'Test cases', 'Evidence'],
                'meta_title' => 'A practical evaluation record | Qevanto',
                'meta_description' => 'Structure evaluation cases around an objective, expected output, explicit criteria, and reviewer-recorded results.',
                'published_at' => '2026-08-12 09:00:00',
                'body' => <<<'ARTICLE'
An evaluation record should help a second reviewer understand what was assessed and how the team reached its conclusion. Begin with a test case that states an objective and, where useful, an expected output. Group related cases into a suite so teams can reuse them consistently.

Write assessment criteria so each one points to an observable property. “Includes the required source” is easier to assess than “is good.” Keep the criteria with the case version that was actually used; changing a case later should not silently rewrite the meaning of an earlier result.

Record outcomes criterion by criterion when possible, then capture the overall result, score if the team uses one, reviewer notes, and the agent or workflow version being evaluated. A score is a record of the team's assessment. It should not automatically change an agent configuration or workflow.

When comparing results, show the dates, versions, and source records that support the comparison. If a score, timestamp, or other value is missing, leave it missing. Transparent limits make an evaluation more useful than a precise-looking number without a reliable source.
ARTICLE,
            ],
            [
                'title' => 'Read run records without overstating what you know',
                'slug' => 'read-run-records-without-overstating-what-you-know',
                'excerpt' => 'Manual and imported execution records can support careful review when sources, timestamps, outcomes, and missing values stay explicit.',
                'category' => 'Operational records',
                'tags' => ['Execution records', 'Imports', 'Reporting'],
                'meta_title' => 'Read run records without overstating what you know | Qevanto',
                'meta_description' => 'Keep execution sources, timestamps, task outcomes, and missing data clear when reviewing AI workflow runs.',
                'published_at' => '2026-10-21 09:00:00',
                'body' => <<<'ARTICLE'
A run record is evidence about an execution, not the execution itself. Label whether information was entered manually or imported, and keep the source identifier or reference when one is available. This small distinction helps people understand where each fact came from.

Record the workflow and version, start and end times when supplied, task statuses, agent activity, and failure or incomplete-work details. Assign a follow-up owner when the team needs someone to investigate. Resource usage and duration belong in the record only when they were actually measured or provided.

Avoid deriving precision from incomplete timestamps. If a start time is missing, do not show a calculated duration. If only some tasks have outcomes, leave the others visibly unrecorded. A clear gap is actionable information; a guessed value can send a review in the wrong direction.

Use the record to connect an event to its surrounding context: the workflow definition, relevant agent version, evaluation result, and issue follow-up. Qevanto is designed to organize that context. Teams continue to run their systems elsewhere and decide what the evidence means.
ARTICLE,
            ],
        ];

        foreach ($articles as $article) {
            $publishedAt = $article['published_at'];
            $article['tags'] = json_encode($article['tags'], JSON_THROW_ON_ERROR);
            $article['status'] = 'published';
            $article['author_id'] = null;
            $article['created_at'] = $publishedAt;
            $article['updated_at'] = $publishedAt;
            DB::table('blog_posts')->insertOrIgnore($article);
        }
    }

    public function down(): void
    {
        $starterArticles = [
            'what-an-agentops-inventory-should-capture' => 'What an AgentOps inventory should capture',
            'version-history-as-a-team-conversation' => 'Version history as a team conversation',
            'design-workflows-people-can-inspect' => 'Design workflows people can inspect',
            'a-practical-evaluation-record-cases-criteria-evidence' => 'A practical evaluation record: cases, criteria, evidence',
            'read-run-records-without-overstating-what-you-know' => 'Read run records without overstating what you know',
        ];

        foreach ($starterArticles as $slug => $title) {
            DB::table('blog_posts')
                ->where('slug', $slug)
                ->where('title', $title)
                ->whereNull('author_id')
                ->delete();
        }
    }
};
