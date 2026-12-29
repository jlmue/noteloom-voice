<?php

namespace App\Actions\Solutions;

use App\Contracts\NoteInterpreterFactoryInterface;
use App\Exceptions\NoteInterpretationFailedException;
use App\Models\Solution;
use App\Models\SolutionMessage;
use Illuminate\Support\Arr;

final readonly class TranslateSolutionContentAction
{
    public function __construct(private NoteInterpreterFactoryInterface $interpreterFactory) {}

    /**
     * Saves a solution or chat message in every other language of the app; its own text stays as written.
     *
     * @throws NoteInterpretationFailedException
     */
    public function translateContent(Solution|SolutionMessage $text): void
    {
        $owner = $text->owner();

        if ($text->content === null || $owner === null) {
            return;
        }

        $translation = $this->interpreterFactory->makeInterpreterFor($owner)->translateContent($text->content);

        if ($translation === null) {
            return;
        }

        $text->update([
            'locale' => $translation->writtenLocale,
            'translations' => Arr::except($translation->texts, $translation->writtenLocale),
        ]);
    }
}
