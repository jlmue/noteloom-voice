<?php

namespace App\Services\Voice;

/**
 * The languages Claude writes every note and task in, the locales of the app.
 */
final readonly class EntryLanguages
{
    /**
     * @param  array<string, string>  $names  the name of each language keyed by locale, e.g. ['de' => 'Deutsch']
     */
    public function __construct(private array $names) {}

    /**
     * @return list<string>
     */
    public function locales(): array
    {
        return array_keys($this->names);
    }

    /**
     * The languages as Claude reads them in a prompt: "en (English), de (Deutsch)".
     */
    public function describe(): string
    {
        return collect($this->names)->map(fn (string $name, string $locale): string => "{$locale} ({$name})")->implode(', ');
    }

    /**
     * The JSON schema of a title and text in every language, keyed by locale.
     *
     * @return array<string, mixed>
     */
    public function textsSchema(): array
    {
        $text = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string', 'description' => 'Headline of at most eight words.'],
                'content' => ['type' => 'string', 'description' => 'The note as clean written text.'],
            ],
            'required' => ['title', 'content'],
            'additionalProperties' => false,
        ];

        return [
            'type' => 'object',
            'properties' => array_fill_keys($this->locales(), $text),
            'required' => $this->locales(),
            'additionalProperties' => false,
        ];
    }

    /**
     * The JSON schema of a plain text in every language, keyed by locale.
     *
     * @return array<string, mixed>
     */
    public function contentsSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_fill_keys($this->locales(), ['type' => 'string']),
            'required' => $this->locales(),
            'additionalProperties' => false,
        ];
    }
}
