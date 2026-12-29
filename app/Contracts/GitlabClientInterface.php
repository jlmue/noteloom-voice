<?php

namespace App\Contracts;

use App\Data\GitlabIssueData;
use App\Data\GitlabIssueDraft;
use App\Data\GitlabNoteData;
use App\Exceptions\GitlabIssueMissingException;
use App\Exceptions\GitlabRequestFailedException;
use App\Models\GitlabConnection;

/**
 * Issues and their comments in the GitLab project of one connection.
 */
interface GitlabClientInterface
{
    /**
     * Every issue whose description matches the term. GitLab searches
     * loosely, so the caller checks the descriptions itself.
     *
     * @return list<GitlabIssueData>
     *
     * @throws GitlabRequestFailedException
     */
    public function searchIssues(GitlabConnection $connection, string $term): array;

    /**
     * @return int the number (iid) GitLab gave the issue in the project
     *
     * @throws GitlabRequestFailedException
     */
    public function createIssue(GitlabConnection $connection, GitlabIssueDraft $issue): int;

    /**
     * Every comment on the issue, all pages.
     *
     * @return list<GitlabNoteData>
     *
     * @throws GitlabIssueMissingException when the issue was deleted in GitLab
     * @throws GitlabRequestFailedException
     */
    public function listIssueNotes(GitlabConnection $connection, int $issueIid): array;

    /**
     * @return int the ID GitLab gave the comment
     *
     * @throws GitlabRequestFailedException
     */
    public function createIssueNote(GitlabConnection $connection, int $issueIid, string $body): int;
}
