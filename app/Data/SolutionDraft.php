<?php

namespace App\Data;

/**
 * What a web search for a note came back with.
 */
final readonly class SolutionDraft
{
    /**
     * @param  list<array{title: string, url: string}>  $sources  the web pages the solution cites
     */
    public function __construct(
        public string $content,
        public array $sources,
    ) {}
}
