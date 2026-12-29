<?php

namespace App\Actions\Solutions;

use App\Contracts\EntryInterface;
use App\Models\User;
use Closure;

/**
 * Queues a paid solution search for every entry without one, important and soonest due first, within each user's daily limit.
 */
final readonly class QueueMissingSolutionsAction
{
    public function __construct(private RequestSolutionAction $requestSolution) {}

    /**
     * @return int how many searches were queued
     */
    public function queueMissingSolutions(): int
    {
        $queued = 0;

        User::query()->whereNotNull('claude_api_key')->where('daily_solution_limit', '>', 0)->each(function (User $user) use (&$queued): void {
            $queued += $this->queueFor($user);
        });

        return $queued;
    }

    private function queueFor(User $user): int
    {
        $entries = $this->listEntriesToSearch($user);

        foreach ($entries as $entry) {
            $this->requestSolution->requestSolution($entry);
        }

        return count($entries);
    }

    /**
     * Notes and tasks are two tables. Each gives its first entries in the
     * order of the search, as many as the limit; together they are sorted
     * once more and cut to the limit.
     *
     * @return array<int, EntryInterface>
     */
    private function listEntriesToSearch(User $user): array
    {
        $limit = $user->daily_solution_limit;

        $tasks = $user->tasks()->open()->whereDoesntHave('solutions')
            ->orderByDesc('is_important')->orderByRaw('due_date is null')->orderBy('due_date')
            ->latest()->latest('id')->limit($limit)->get();

        $notes = $user->notes()->whereDoesntHave('solutions')
            ->orderByDesc('is_important')
            ->latest()->latest('id')->limit($limit)->get();

        return collect([...$tasks, ...$notes])->sortBy($this->searchOrder())->take($limit)->values()->all();
    }

    /**
     * The limit may not cover everything, so the order decides: what is
     * important first, then what is due soonest, then what is newest. Notes
     * have no due date, so they follow the tasks that have one.
     *
     * @return list<Closure(EntryInterface, EntryInterface): int>
     */
    private function searchOrder(): array
    {
        return [
            fn (EntryInterface $a, EntryInterface $b): int => $b->is_important <=> $a->is_important,
            fn (EntryInterface $a, EntryInterface $b): int => ($a->dueDate() === null) <=> ($b->dueDate() === null),
            fn (EntryInterface $a, EntryInterface $b): int => $a->dueDate() <=> $b->dueDate(),
            fn (EntryInterface $a, EntryInterface $b): int => $b->created_at <=> $a->created_at,
            fn (EntryInterface $a, EntryInterface $b): int => $b->id <=> $a->id,
        ];
    }
}
