<?php

namespace App\Services\Gitlab;

use App\Data\GitlabCommentDraft;
use App\Data\GitlabIssueDraft;
use App\Enums\SolutionMessageRoleEnum;
use App\Models\Solution;
use App\Models\SolutionMessage;
use App\Models\Task;
use Illuminate\Support\Str;

/**
 * Writes a task as an issue and its solutions and chat as comments, each with a hidden marker the sync finds them by.
 */
final readonly class GitlabIssueFormatter
{
    /** GitLab accepts no longer issue title. */
    private const int TITLE_LIMIT = 255;

    public function taskMarker(Task $task): string
    {
        return "<!-- noteloom-task:{$task->id} -->";
    }

    /**
     * What to search GitLab for; the result still has to contain the whole marker.
     */
    public function taskSearchTerm(Task $task): string
    {
        return "noteloom-task:{$task->id}";
    }

    public function toIssueDraft(Task $task): GitlabIssueDraft
    {
        $parts = [
            trim($task->content),
            $task->due_date === null ? '' : '**Due:** '.$task->due_date->toDateString(),
            $this->taskMarker($task),
        ];

        return new GitlabIssueDraft(
            title: Str::limit($task->title, self::TITLE_LIMIT - 3),
            description: $this->joinParts($parts),
            dueDate: $task->due_date,
        );
    }

    /**
     * The comments of a task in the order they were written: each found
     * solution, followed by its chat.
     *
     * @return list<GitlabCommentDraft>
     */
    public function toCommentDrafts(Task $task): array
    {
        $drafts = [];

        foreach ($task->solutions()->found()->oldest('id')->get() as $solution) {
            $drafts[] = $this->toSolutionDraft($solution);

            foreach ($solution->messages()->postable()->get() as $message) {
                $drafts[] = $this->toMessageDraft($message);
            }
        }

        return $drafts;
    }

    private function toSolutionDraft(Solution $solution): GitlabCommentDraft
    {
        $marker = "<!-- noteloom-solution:{$solution->id} -->";

        return new GitlabCommentDraft($solution, $marker, $this->joinParts([
            '**Claude**',
            trim((string) $solution->content),
            $this->formatSources($solution->sources ?? []),
            $marker,
        ]));
    }

    private function toMessageDraft(SolutionMessage $message): GitlabCommentDraft
    {
        $marker = "<!-- noteloom-message:{$message->id} -->";

        return new GitlabCommentDraft($message, $marker, $this->joinParts([
            $message->role === SolutionMessageRoleEnum::User ? '**You**' : '**Claude**',
            trim((string) $message->content),
            $this->formatSources($message->sources ?? []),
            $marker,
        ]));
    }

    /**
     * The web pages Claude cited as a Markdown list, empty without any.
     *
     * @param  list<array{title: string, url: string}>  $sources
     */
    private function formatSources(array $sources): string
    {
        if ($sources === []) {
            return '';
        }

        $lines = array_map(function (array $source): string {
            $title = str_replace(['[', ']'], ['\[', '\]'], $source['title']);
            $url = str_replace([' ', '(', ')'], ['%20', '%28', '%29'], $source['url']);

            return "- [{$title}]({$url})";
        }, $sources);

        return "**Sources**\n\n".implode("\n", $lines);
    }

    /**
     * @param  list<string>  $parts
     */
    private function joinParts(array $parts): string
    {
        return implode("\n\n", array_filter($parts, fn (string $part): bool => $part !== ''));
    }
}
