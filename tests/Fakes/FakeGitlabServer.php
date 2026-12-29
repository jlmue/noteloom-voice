<?php

namespace Tests\Fakes;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * A GitLab project in memory, answering through Http::fake(): it keeps the
 * issues and comments it is sent, searches as loosely as GitLab does and
 * lists in pages. No request ever leaves the machine.
 */
class FakeGitlabServer
{
    public const string PROJECT_URL = 'https://gitlab.example.com/api/v4/projects/team%2Ftasks';

    /** @var array<int, array{iid: int, title: string, description: string, due_date: string|null}> */
    public array $issues = [];

    /** @var array<int, list<array{id: int, body: string}>> comments by issue number */
    public array $notes = [];

    /** How many rows one page of a list holds. */
    public int $pageSize = 100;

    /** Answer every request with this status. */
    public ?int $failWithStatus = null;

    /** Answer the n-th POST of a comment with a server error, counted from 1. */
    public ?int $failNotePostNumber = null;

    public bool $isUnreachable = false;

    private int $lastNoteId = 500;

    private int $notePosts = 0;

    public static function start(): self
    {
        $server = new self;

        Http::preventStrayRequests();
        Http::fake(fn (Request $request): PromiseInterface => $server->answer($request));

        return $server;
    }

    public function addIssue(string $description, string $title = 'An issue'): int
    {
        $iid = count($this->issues) + 1;

        $this->issues[$iid] = ['iid' => $iid, 'title' => $title, 'description' => $description, 'due_date' => null];
        $this->notes[$iid] = [];

        return $iid;
    }

    public function addNote(int $issueIid, string $body): int
    {
        $this->notes[$issueIid][] = ['id' => ++$this->lastNoteId, 'body' => $body];

        return $this->lastNoteId;
    }

    /**
     * The texts of an issue's comments, oldest first.
     *
     * @return list<string>
     */
    public function noteBodies(int $issueIid): array
    {
        return array_column($this->notes[$issueIid] ?? [], 'body');
    }

    /**
     * How many requests of the given method were sent so far.
     */
    public function countRequests(?string $method = null): int
    {
        return Http::recorded(fn (Request $request): bool => $method === null || $request->method() === $method)->count();
    }

    private function answer(Request $request): PromiseInterface
    {
        if ($this->isUnreachable) {
            throw new ConnectionException('Could not resolve host.');
        }

        if ($this->failWithStatus !== null) {
            return Http::response(['message' => 'secret detail in the response body'], $this->failWithStatus);
        }

        $path = parse_url($request->url(), PHP_URL_PATH);

        if (! is_string($path) || ! str_starts_with($request->url(), self::PROJECT_URL.'/')) {
            return Http::response(['message' => '404 Project Not Found'], 404);
        }

        return $this->route($request, substr($path, strlen((string) parse_url(self::PROJECT_URL, PHP_URL_PATH)) + 1));
    }

    private function route(Request $request, string $path): PromiseInterface
    {
        $isPost = $request->method() === 'POST';

        if ($path === 'issues') {
            return $isPost ? $this->createIssue($request) : $this->searchIssues($request);
        }

        if (preg_match('#^issues/(\d+)/notes$#', $path, $matches) !== 1 || ! isset($this->issues[(int) $matches[1]])) {
            return Http::response(['message' => '404 Not found'], 404);
        }

        return $isPost ? $this->createNote($request, (int) $matches[1]) : $this->paginate($request, $this->notes[(int) $matches[1]]);
    }

    private function createIssue(Request $request): PromiseInterface
    {
        $iid = $this->addIssue($request['description'], $request['title']);
        $this->issues[$iid]['due_date'] = $request->data()['due_date'] ?? null;

        return Http::response($this->issues[$iid], 201);
    }

    /**
     * Like GitLab: every issue whose description contains the term somewhere.
     */
    private function searchIssues(Request $request): PromiseInterface
    {
        $term = (string) ($request->data()['search'] ?? '');

        return $this->paginate($request, array_values(array_filter(
            $this->issues,
            fn (array $issue): bool => str_contains($issue['description'], $term),
        )));
    }

    private function createNote(Request $request, int $issueIid): PromiseInterface
    {
        if (++$this->notePosts === $this->failNotePostNumber) {
            return Http::response(['message' => '500 Internal Server Error'], 500);
        }

        $id = $this->addNote($issueIid, $request['body']);

        return Http::response(['id' => $id, 'body' => $request['body']], 201);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function paginate(Request $request, array $rows): PromiseInterface
    {
        $page = max(1, (int) ($request->data()['page'] ?? 1));
        $hasNextPage = count($rows) > $page * $this->pageSize;

        return Http::response(
            array_slice($rows, ($page - 1) * $this->pageSize, $this->pageSize),
            200,
            ['x-next-page' => $hasNextPage ? (string) ($page + 1) : ''],
        );
    }
}
