<?php

namespace App\Jobs;

use App\Actions\Translations\TranslateEntryAction;
use App\Contracts\EntryInterface;
use App\Data\EntryText;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Lets Claude write a typed or edited note or task in every language of the app.
 * When it fails, Laravel logs why and the entry keeps showing the language it has.
 * The payload carries the note's text, so it is encrypted in the queue tables.
 */
class TranslateEntryJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public EntryInterface&Model $entry,
        public string $locale,
        public EntryText $source,
    ) {}

    public function handle(TranslateEntryAction $translateEntry): void
    {
        $translateEntry->translateEntry($this->entry, $this->locale, $this->source);
    }
}
