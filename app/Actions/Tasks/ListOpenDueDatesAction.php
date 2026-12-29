<?php

namespace App\Actions\Tasks;

use App\Models\User;
use Carbon\CarbonInterface;

final readonly class ListOpenDueDatesAction
{
    /**
     * The days from yesterday to tomorrow on which an open task is due.
     *
     * The browser picks its own today from them, because the user's day can
     * differ from the server's by a time zone.
     *
     * @return list<string>
     */
    public function listOpenDueDatesAroundToday(User $user): array
    {
        $days = $user->tasks()
            ->open()
            ->whereDate('due_date', '>=', today()->subDay())
            ->whereDate('due_date', '<=', today()->addDay())
            ->orderBy('due_date')
            ->pluck('due_date')
            ->map(fn (CarbonInterface $day): string => $day->toDateString())
            ->unique();

        return array_values($days->all());
    }
}
