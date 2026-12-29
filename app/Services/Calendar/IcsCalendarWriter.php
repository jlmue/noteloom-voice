<?php

namespace App\Services\Calendar;

use App\Data\CalendarEventData;
use Carbon\CarbonImmutable;

/**
 * Writes tasks as an iCalendar file (RFC 5545), the format every calendar imports.
 */
final readonly class IcsCalendarWriter
{
    /** RFC 5545 section 3.1: a line holds at most 75 octets, the line break not counted. */
    private const int MAX_LINE_OCTETS = 75;

    /**
     * @param  iterable<CalendarEventData>  $events
     */
    public function writeCalendar(iterable $events, string $calendarName): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.$this->escapeText(config()->string('app.name')).'//Tasks//EN',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:'.$this->escapeText($calendarName),
        ];

        foreach ($events as $event) {
            $lines = [...$lines, ...$this->eventLines($event)];
        }

        $lines[] = 'END:VCALENDAR';

        // RFC 5545 asks for CRLF after every line, the last one included.
        return implode("\r\n", array_map($this->foldLine(...), $lines))."\r\n";
    }

    /**
     * @return list<string>
     */
    private function eventLines(CalendarEventData $event): array
    {
        return array_values(array_filter([
            'BEGIN:VEVENT',
            'UID:'.$event->uid(),
            'DTSTAMP:'.$this->formatMoment(CarbonImmutable::now()),
            'LAST-MODIFIED:'.$this->formatMoment($event->updatedAt),
            'DTSTART;VALUE=DATE:'.$event->day->format('Ymd'),
            'DTEND;VALUE=DATE:'.$event->dayAfter()->format('Ymd'),
            'SUMMARY:'.$this->escapeText($event->title),
            $event->description === '' ? null : 'DESCRIPTION:'.$this->escapeText($event->description),
            $event->isImportant ? 'PRIORITY:1' : null,
            // A task is something to do on that day; it does not make the day busy.
            'TRANSP:TRANSPARENT',
            'END:VEVENT',
        ]));
    }

    private function formatMoment(CarbonImmutable $moment): string
    {
        return $moment->utc()->format('Ymd\THis\Z');
    }

    /**
     * RFC 5545 section 3.3.11: backslash, semicolon and comma are escaped, a
     * line break becomes the two characters "\n".
     */
    private function escapeText(string $text): string
    {
        $escaped = str_replace(['\\', ';', ','], ['\\\\', '\;', '\\,'], $text);

        return str_replace(["\r\n", "\r", "\n"], '\\n', $escaped);
    }

    /**
     * Breaks a long line into several; each continuation starts with a space.
     * The break never falls inside a UTF-8 character, which would garble it.
     */
    private function foldLine(string $line): string
    {
        $folded = '';
        $octets = 0;

        foreach (mb_str_split($line, 1, 'UTF-8') as $character) {
            if ($octets + strlen($character) > self::MAX_LINE_OCTETS) {
                $folded .= "\r\n ";
                $octets = 1;
            }

            $folded .= $character;
            $octets += strlen($character);
        }

        return $folded;
    }
}
