<?php

namespace App\Actions\Tasks;

use App\Actions\Translations\QueueEntryTranslationAction;
use App\Data\TaskData;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateTaskAction
{
    public function __construct(private QueueEntryTranslationAction $queueTranslation) {}

    /**
     * A task written in one language gets the others from Claude on the queue.
     */
    public function createTask(User $user, TaskData $data): Task
    {
        // One transaction, so what the observers queue after the commit sees the title and text.
        $task = DB::transaction(fn (): Task => $user->tasks()->create([...$data->textAttributes(), ...$data->toAttributes()]));

        $this->queueTranslation->queueTranslation($task);

        return $task;
    }
}
