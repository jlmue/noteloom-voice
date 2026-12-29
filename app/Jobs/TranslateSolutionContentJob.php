<?php

namespace App\Jobs;

use App\Actions\Solutions\TranslateSolutionContentAction;
use App\Models\Solution;
use App\Models\SolutionMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Lets Claude write a solution or chat message in every language of the app.
 * When it fails, Laravel logs why and the text keeps showing its own language.
 */
class TranslateSolutionContentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Solution|SolutionMessage $text) {}

    public function handle(TranslateSolutionContentAction $translateContent): void
    {
        $translateContent->translateContent($this->text);
    }
}
