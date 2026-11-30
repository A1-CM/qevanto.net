<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COVER_IMAGE = '/images/qevanto-site-image.webp';

    public function up(): void
    {
        foreach ($this->articleAdditions() as $slug => $addition) {
            $article = DB::table('blog_posts')->where('slug', $slug)->first();

            if (! $article) {
                continue;
            }

            $body = rtrim((string) $article->body);
            $updatedBody = str_ends_with($body, $addition)
                ? $body
                : $body."\n\n".$addition;
            $updates = ['body' => $updatedBody];

            if (! $article->cover_image_url) {
                $updates['cover_image_url'] = self::COVER_IMAGE;
            }

            DB::table('blog_posts')->where('id', $article->id)->update($updates);
        }
    }

    public function down(): void
    {
        foreach ($this->articleAdditions() as $slug => $addition) {
            $article = DB::table('blog_posts')->where('slug', $slug)->first();

            if (! $article) {
                continue;
            }

            $body = rtrim((string) $article->body);
            $suffix = "\n\n".$addition;
            $updates = [];

            if (str_ends_with($body, $suffix)) {
                $updates['body'] = rtrim(substr($body, 0, -strlen($suffix)));
            }

            if ($article->cover_image_url === self::COVER_IMAGE) {
                $updates['cover_image_url'] = null;
            }

            if ($updates !== []) {
                DB::table('blog_posts')->where('id', $article->id)->update($updates);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function articleAdditions(): array
    {
        return [
            'what-an-agentops-inventory-should-capture' => <<<'ARTICLE'

An inventory also helps with the handoff between the person who configures an agent and the people who review its use. A teammate should be able to follow a profile to the workflow tasks that reference it, then locate the recorded evaluations or run evidence that give those references context. The connection is a map for review; it is not a live view of an external runtime.

Teams can make the inventory more dependable by agreeing on a small set of naming and change-note conventions. Use categories consistently, write responsibilities in language that explains the work, and record a short reason when a configuration version changes. If a detail has not been confirmed, label it as unknown and assign a follow-up rather than filling the gap with a guess.

Review the inventory when an agent is added to a workflow, when ownership changes, and when a team retires a profile. Those moments keep a list from becoming an archive that nobody trusts. The goal is not to record every implementation detail. It is to preserve enough context for another person to understand what the team believes the agent is for and which records relate to it.
ARTICLE,
            'version-history-as-a-team-conversation' => <<<'ARTICLE'

A useful review can start with three questions: what was changed, what prompted the change, and which existing records should be interpreted against the previous version? The answers help a team distinguish a proposal from a decision and a configuration record from an observed result. Keep the note short enough to scan, but specific enough that a future reviewer will not need to reconstruct the conversation from memory.

Version history is most valuable when the surrounding process stays consistent. Agree on who is allowed to create a new version, require a change summary, and link the version to a workflow or evaluation when that relationship is known. Avoid treating a version number as proof that a change reached production. A separate deployment or runtime system remains the source for that fact.

During a review, compare versions alongside the evidence recorded for each one. If the evaluation case changed at the same time as the agent, say so; otherwise the comparison may hide an important difference. Keep unknowns visible, and do not infer that a higher score or newer version is automatically better. The history should support a team's judgment, not make the decision on its behalf.
ARTICLE,
            'design-workflows-people-can-inspect' => <<<'ARTICLE'

It is helpful to draw the ordinary path and at least one exception path before calling a workflow complete. What happens when a required source is unavailable? Who decides whether a result needs review? Can a task be retried, skipped, or marked incomplete? Even when the answer is “not decided yet,” recording the question gives the team a concrete place to continue the design discussion.

Dependencies should explain the relationship between tasks, not merely their order on a page. A clear condition can say that review follows a successful research step, or that a human check is required after a failed result. Keep the condition readable to people who did not design the workflow and make its limits explicit. A workflow record describes intended coordination; it does not evaluate the condition or move work automatically.

After the definition is reviewed, preserve it as a version and use execution records to capture what a separate system or person reports happened. Comparing those two views can reveal where the process needs clarification. It also prevents a documentation page from being mistaken for an orchestration service.
ARTICLE,
            'a-practical-evaluation-record-cases-criteria-evidence' => <<<'ARTICLE'

Before comparing two results, check whether they used the same case, criteria, data source, and agent or workflow version. If any of those changed, the difference may be meaningful, but it is not a controlled comparison. Include enough context in the record for another reviewer to spot that distinction without guessing.

It is also useful to preserve the evidence behind a judgment. A short reviewer note can explain why a criterion passed, failed, or needs another look. Avoid turning that note into a universal claim about performance. A result describes one assessment under the recorded conditions; it does not guarantee how the system will behave in a different context.

Keep summary metrics honest about their inputs. Calculate an average only from numeric scores that were actually recorded, show how many results contributed, and leave unscored cases visible. A report that names its date range, included versions, and missing values is easier to challenge and improve than a polished number with no traceable source.
ARTICLE,
            'read-run-records-without-overstating-what-you-know' => <<<'ARTICLE'

An import process should retain enough provenance for a reviewer to understand where a row came from. Keep the external identifier when one exists, note the import source, and confirm that the selected workflow version and agent references belong to the same workspace. If the source file omits a timestamp or task outcome, preserve that omission rather than deriving a value that the source did not provide.

Before using run records in a report, check for duplicate identifiers, inconsistent status labels, and partial task lists. A quick review of these conditions can prevent an incomplete import from looking like a complete execution. Keep any mapping rules documented with the team's import process so future reviewers can explain how source fields became workspace records.

The same care applies to duration and resource usage. Show those values only when they were measured by the originating system or supplied in the record, and identify the period used for comparisons. Qevanto can organize the evidence and calculate summaries from recorded values, but the team remains responsible for interpreting the source and deciding what action to take.
ARTICLE,
        ];
    }
};
