<?php

namespace App\Data;

/**
 * A typed note or task as Claude wrote it in every language of the app.
 */
final readonly class EntryTranslation
{
    /**
     * @param  string  $writtenLocale  the language the user wrote in, the main one when they mixed languages
     * @param  array<string, EntryText>  $texts  title and text keyed by locale
     */
    public function __construct(
        public string $writtenLocale,
        public array $texts,
    ) {}
}
