<?php

namespace App\Data;

/**
 * A plain text as Claude wrote it in every language of the app.
 */
final readonly class ContentTranslation
{
    /**
     * @param  string  $writtenLocale  the language the original is written in, the main one when it mixes languages
     * @param  array<string, string>  $texts  the text keyed by locale
     */
    public function __construct(
        public string $writtenLocale,
        public array $texts,
    ) {}
}
