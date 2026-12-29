<?php

namespace App\Actions\Gitlab;

use App\Contracts\GitlabClientInterface;
use App\Data\GitlabNoteData;
use App\Exceptions\GitlabIssueMissingException;
use App\Exceptions\GitlabRequestFailedException;
use App\Models\GitlabConnection;
use App\Models\Task;
use App\Services\Gitlab\GitlabIssueFormatter;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes one task, its solution and its chat into GitLab; safe to rerun thanks to the hidden markers and stored IDs.
 */
final readonly class SyncTaskToGitlabAction
{
    public function __construct(
        private GitlabClientInterface $gitlab,
        private GitlabIssueFormatter $formatter,
        private ForgetGitlabIdsAction $forgetGitlabIds,
    ) {}

    /**
     * @throws GitlabRequestFailedException
     */
    public function syncTask(Task $task, GitlabConnection $connection): void
    {
        if ($task->user_id !== $connection->user_id) {
            return;
        }

        $issueIid = $task->gitlab_issue_iid ?? $this->findOrCreateIssue($task, $connection);

        try {
            $notes = $this->gitlab->listIssueNotes($connection, $issueIid);
        } catch (GitlabIssueMissingException) {
            // Deleted in GitLab: the next run creates the issue and its comments anew.
            $this->forgetGitlabIds->forgetIdsOfTask($task);

            return;
        }

        $this->postMissingComments($task, $connection, $issueIid, $notes);
    }

    /**
     * An issue that carries the task's marker is taken over: it was created
     * by a run that could not store its number. GitLab searches loosely
     * ("task:1" also finds "task:12"), so the whole marker must be there.
     */
    private function findOrCreateIssue(Task $task, GitlabConnection $connection): int
    {
        $marker = $this->formatter->taskMarker($task);

        foreach ($this->gitlab->searchIssues($connection, $this->formatter->taskSearchTerm($task)) as $issue) {
            if (str_contains($issue->description, $marker)) {
                return $this->remember($task, 'gitlab_issue_iid', $issue->iid);
            }
        }

        return $this->remember($task, 'gitlab_issue_iid', $this->gitlab->createIssue($connection, $this->formatter->toIssueDraft($task)));
    }

    /**
     * What GitLab already shows decides, not the IDs stored here: a comment
     * whose marker is on the issue is only noted, any other is posted.
     *
     * @param  list<GitlabNoteData>  $notes
     */
    private function postMissingComments(Task $task, GitlabConnection $connection, int $issueIid, array $notes): void
    {
        foreach ($this->formatter->toCommentDrafts($task) as $draft) {
            $noteId = $this->findNoteId($notes, $draft->marker)
                ?? $this->gitlab->createIssueNote($connection, $issueIid, $draft->body);

            $this->remember($draft->source, 'gitlab_note_id', $noteId);
        }
    }

    /**
     * @param  list<GitlabNoteData>  $notes
     */
    private function findNoteId(array $notes, string $marker): ?int
    {
        foreach ($notes as $note) {
            if (str_contains($note->body, $marker)) {
                return $note->id;
            }
        }

        return null;
    }

    /**
     * Saved without model events and without touching "updated at": noting
     * an ID is no change to the task, so no calendar sync is queued for it.
     */
    private function remember(Model $model, string $column, int $id): int
    {
        if ($model->getAttribute($column) !== $id) {
            Model::withoutTimestamps(fn (): bool => $model->forceFill([$column => $id])->saveQuietly());
        }

        return $id;
    }
}
