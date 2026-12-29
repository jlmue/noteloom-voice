<?php

use App\Data\CalendarEventData;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use App\Services\Calendar\IcsCalendarWriter;
use Carbon\CarbonImmutable;

/**
 * Undo the line folding of RFC 5545, so a test can look for whole values.
 */
function unfoldIcs(string $ics): string
{
    return str_replace("\r\n ", '', $ics);
}

it('sends guests to the login page', function () {
    $this->get(route('calendar.export'))->assertRedirect(route('login'));
});

it('downloads the tasks with a due date as an iCalendar file', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 09:30:00', 'UTC'));
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Call the dentist', 'content' => 'Ask for a morning slot']);

    $response = $this->actingAs($user)->get(route('calendar.export'))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('text/calendar; charset=utf-8')
        ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename="noteloom-tasks.ics"');

    $host = parse_url(config('app.url'), PHP_URL_HOST);

    expect($response->getContent())
        ->toStartWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//")
        ->toEndWith("END:VEVENT\r\nEND:VCALENDAR\r\n")
        ->toContain("\r\nCALSCALE:GREGORIAN\r\n")
        ->toContain("\r\nX-WR-CALNAME:")
        ->toContain("\r\nUID:task-{$task->id}@{$host}\r\n")
        ->toContain("\r\nDTSTAMP:20270301T093000Z\r\n")
        ->toContain("\r\nLAST-MODIFIED:20270301T093000Z\r\n")
        ->toContain("\r\nDTSTART;VALUE=DATE:20270315\r\n")
        ->toContain("\r\nDTEND;VALUE=DATE:20270316\r\n")
        ->toContain("\r\nSUMMARY:Call the dentist\r\n")
        ->toContain("\r\nDESCRIPTION:Ask for a morning slot\r\n")
        ->not->toContain('PRIORITY');
});

it('ends an event on the last day of a month in the next month', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-12-31'))->create();

    expect($this->actingAs($user)->get(route('calendar.export'))->getContent())
        ->toContain('DTSTART;VALUE=DATE:20271231')
        ->toContain('DTEND;VALUE=DATE:20280101');
});

it('exports only the own tasks that have a due date', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Mine with a date']);
    Task::factory()->for($user)->create(['title' => 'Mine without a date']);
    Note::factory()->for($user)->create(['title' => 'A plain note']);
    Task::factory()->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Task of someone else']);

    $ics = $this->actingAs($user)->get(route('calendar.export'))->getContent();

    expect(substr_count($ics, 'BEGIN:VEVENT'))->toBe(1)
        ->and($ics)->toContain('SUMMARY:Mine with a date');
});

it('marks completed and important tasks', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->completed()->important()->create(['title' => 'Tax return']);

    expect($this->actingAs($user)->get(route('calendar.export'))->getContent())
        ->toContain("\r\nSUMMARY:✓ Tax return\r\n")
        ->toContain("\r\nPRIORITY:1\r\n");
});

it('escapes backslash, semicolon, comma and line breaks', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create([
        'title' => 'Buy milk, eggs; bread',
        'content' => "Path C:\\temp\r\nsecond line\nthird",
    ]);

    expect(unfoldIcs($this->actingAs($user)->get(route('calendar.export'))->getContent()))
        ->toContain('SUMMARY:Buy milk\\, eggs\; bread')
        ->toContain('DESCRIPTION:Path C:\\\\temp\\nsecond line\\nthird');
});

it('folds long lines at 75 octets without splitting a character', function () {
    $user = User::factory()->create();
    $content = str_repeat('Größe prüfen – äöü ✓ ', 30);
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['content' => $content]);

    $ics = $this->actingAs($user)->get(route('calendar.export'))->getContent();

    foreach (explode("\r\n", $ics) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)
            ->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }

    expect(unfoldIcs($ics))->toContain('DESCRIPTION:'.rtrim($content).' ');
});

it('leaves out an empty description', function () {
    $event = new CalendarEventData(7, 'Title', '', CarbonImmutable::parse('2027-03-15'), false, CarbonImmutable::now());

    expect(app(IcsCalendarWriter::class)->writeCalendar([$event], 'Tasks'))->not->toContain('DESCRIPTION');
});

it('writes an empty calendar for a user without tasks', function () {
    expect($this->actingAs(User::factory()->create())->get(route('calendar.export'))->getContent())
        ->toStartWith('BEGIN:VCALENDAR')
        ->not->toContain('BEGIN:VEVENT');
});
