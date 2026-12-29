<?php

namespace App\Models\Concerns;

/**
 * A text Claude or the user wrote once, in "content", with its translations beside it.
 *
 * @property string|null $content
 * @property string|null $locale
 * @property array<string, string>|null $translations
 */
trait HasTranslatedContent
{
    /**
     * The text in $locale, or the original while that language is missing.
     */
    public function contentIn(string $locale): ?string
    {
        return $this->translations[$locale] ?? $this->content;
    }

    public function isTranslated(): bool
    {
        return $this->locale !== null;
    }
}
