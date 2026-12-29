<?php

namespace App\Services\Gitlab;

use App\Contracts\GitlabClientInterface;
use App\Data\GitlabIssueData;
use App\Data\GitlabIssueDraft;
use App\Data\GitlabNoteData;
use App\Enums\GitlabErrorEnum;
use App\Exceptions\GitlabIssueMissingException;
use App\Exceptions\GitlabRequestFailedException;
use App\Models\GitlabConnection;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The only class that talks to GitLab; it follows no redirect, so the token never reaches another address.
 */
final readonly class GitlabClient implements GitlabClientInterface
{
    private const int PER_PAGE = 100;

    /** A list longer than this is not read to its end; the run fails and nothing is posted. */
    private const int MAX_PAGES = 100;

    public function searchIssues(GitlabConnection $connection, string $term): array
    {
        $issues = $this->fetchAllPages($connection, 'issues', ['search' => $term, 'in' => 'description']);

        return array_map(fn (array $issue): GitlabIssueData => new GitlabIssueData(
            iid: $this->readId($issue, 'iid'),
            description: is_string($issue['description'] ?? null) ? $issue['description'] : '',
        ), $issues);
    }

    public function createIssue(GitlabConnection $connection, GitlabIssueDraft $issue): int
    {
        $response = $this->send($connection, fn (PendingRequest $request): Response => $request->post($this->projectUrl($connection, 'issues'), array_filter([
            'title' => $issue->title,
            'description' => $issue->description,
            'due_date' => $issue->dueDate?->toDateString(),
        ], fn (?string $value): bool => $value !== null)));

        return $this->readId($this->ensureSuccessful($response)->json(), 'iid');
    }

    public function listIssueNotes(GitlabConnection $connection, int $issueIid): array
    {
        try {
            $notes = $this->fetchAllPages($connection, "issues/{$issueIid}/notes", ['sort' => 'asc']);
        } catch (GitlabRequestFailedException $exception) {
            throw $exception->error === GitlabErrorEnum::NotFound
                ? GitlabIssueMissingException::becauseGitlabDoesNotKnowIt()
                : $exception;
        }

        return array_map(fn (array $note): GitlabNoteData => new GitlabNoteData(
            id: $this->readId($note, 'id'),
            body: is_string($note['body'] ?? null) ? $note['body'] : '',
        ), $notes);
    }

    public function createIssueNote(GitlabConnection $connection, int $issueIid, string $body): int
    {
        $response = $this->send($connection, fn (PendingRequest $request): Response => $request
            ->post($this->projectUrl($connection, "issues/{$issueIid}/notes"), ['body' => $body]));

        return $this->readId($this->ensureSuccessful($response)->json(), 'id');
    }

    /**
     * GitLab lists in pages and names the next one in the x-next-page header,
     * which is empty on the last page.
     *
     * @param  array<string, string>  $query
     * @return list<array<mixed>>
     */
    private function fetchAllPages(GitlabConnection $connection, string $path, array $query): array
    {
        $rows = [];
        $page = '1';

        for ($fetched = 0; $page !== ''; $fetched++) {
            if ($fetched === self::MAX_PAGES) {
                throw GitlabRequestFailedException::becauseAnswerWasIncomplete();
            }

            $response = $this->ensureSuccessful($this->send($connection, fn (PendingRequest $request): Response => $request
                ->get($this->projectUrl($connection, $path), [...$query, 'per_page' => self::PER_PAGE, 'page' => $page])));

            $rows = [...$rows, ...$this->readRows($response)];
            $page = trim($response->header('x-next-page'));
        }

        return $rows;
    }

    /**
     * @param  Closure(PendingRequest): Response  $send
     */
    private function send(GitlabConnection $connection, Closure $send): Response
    {
        $request = Http::withHeaders(['PRIVATE-TOKEN' => $connection->token])
            ->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->timeout(config()->integer('gitlab.timeout_seconds'));

        try {
            return $send($request);
        } catch (ConnectionException) {
            throw GitlabRequestFailedException::becauseServerDidNotAnswer();
        }
    }

    /**
     * Only the status is kept of a failed answer, never its body.
     */
    private function ensureSuccessful(Response $response): Response
    {
        if (! $response->successful()) {
            throw GitlabRequestFailedException::becauseOfStatus($response->status());
        }

        return $response;
    }

    /**
     * @return list<array<mixed>>
     */
    private function readRows(Response $response): array
    {
        $rows = $response->json();

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw GitlabRequestFailedException::becauseAnswerWasIncomplete();
        }

        return array_values(array_filter($rows, is_array(...)));
    }

    private function readId(mixed $row, string $key): int
    {
        $id = is_array($row) ? ($row[$key] ?? null) : null;

        return is_int($id) && $id > 0 ? $id : throw GitlabRequestFailedException::becauseAnswerWasIncomplete();
    }

    /**
     * A project path contains slashes, which the API wants encoded.
     */
    private function projectUrl(GitlabConnection $connection, string $path): string
    {
        return $connection->base_url.'/api/v4/projects/'.rawurlencode($connection->project).'/'.$path;
    }
}
