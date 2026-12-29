<?php

namespace App\Data;

use App\Models\Task;
use Carbon\CarbonImmutable;
use LogicException;

/**
 * A task as a calendar shows it: an all-day event on its due date.
 */
final readonly class CalendarEventData
{
    public const string COMPLETED_PREFIX = '✓ ';

    public function __construct(
        public int $taskId,
        public string $title,
        public string $description,
        public CarbonImmutable $day,
        public bool $isImportant,
        public CarbonImmutable $updatedAt,
    ) {}

    /**
     * A completed task keeps its day and gets a check mark, so the calendar
     * shows what was done.
     */
    public static function fromTask(Task $task): self
    {
        $day = $task->due_date ?? throw new LogicException('Only a task with a due date becomes a calendar event.');

        return new self(
            taskId: $task->id,
            title: ($task->isCompleted() ? self::COMPLETED_PREFIX : '').$task->title,
            description: $task->content,
            day: $day->startOfDay(),
            isImportant: $task->is_important,
            updatedAt: $task->updated_at ?? CarbonImmutable::now(),
        );
    }

    /**
     * Calendars count the end of an all-day event exclusively: the day after.
     */
    public function dayAfter(): CarbonImmutable
    {
        return $this->day->addDay();
    }

    /**
     * The same for every export and sync, so calendars recognise the event again.
     */
    public function uid(): string
    {
        $host = parse_url(config()->string('app.url'), PHP_URL_HOST) ?: 'localhost';

        return "task-{$this->taskId}@{$host}";
    }
}
