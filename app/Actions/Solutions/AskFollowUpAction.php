<?php

namespace App\Actions\Solutions;

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Jobs\AnswerFollowUpJob;
use App\Models\Solution;
use Illuminate\Support\Facades\DB;

final readonly class AskFollowUpAction
{
    public function __construct(private QueueSolutionTranslationAction $queueTranslation) {}

    /**
     * Save the question and an empty reply right away and let the queue fill
     * the reply, so the request does not wait for Claude.
     */
    public function askFollowUp(Solution $solution, string $question): Solution
    {
        [$asked, $reply] = DB::transaction(fn (): array => [
            $solution->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => $question]),
            $solution->messages()->create([
                'role' => SolutionMessageRoleEnum::Assistant,
                'status' => SolutionStatusEnum::Searching,
            ]),
        ]);

        AnswerFollowUpJob::dispatch($reply);
        $this->queueTranslation->queueTranslation($asked);

        return $solution->load('messages');
    }
}
