<?php

use App\Models\Note;
use App\Models\Solution;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Inertia\Testing\AssertableInertia;

it('moves a deleted note to the archive and keeps its solutions', function () {
    $note = Note::factory()->create();
    $note->solutions()->create(['content' => 'An answer.']);

    $this->actingAs($note->user)->from(route('notes.index'))
        ->delete(route('notes.destroy', $note))
        ->assertRedirect(route('notes.index'))
        ->assertInertiaFlash('toast.message', 'Note moved to the archive.');

    expect(Note::query()->count())->toBe(0)
        ->and(Note::onlyTrashed()->count())->toBe(1)
        ->and(Solution::query()->count())->toBe(1);
});

it('hides an archived note from the list', function () {
    $note = Note::factory()->create();
    $note->delete();

    $this->actingAs($note->user)->get(route('notes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 0));
});

it('removes notes for good a month after they were deleted, with their solutions', function () {
    $old = Note::factory()->create();
    $old->solutions()->create(['content' => 'An answer.']);
    $recent = Note::factory()->create();
    $kept = Note::factory()->create(['created_at' => now()->subYear()]);

    $this->travelTo(now()->subMonth()->subMinute(), fn () => $old->delete());
    $this->travelTo(now()->subDays(20), fn () => $recent->delete());

    $this->artisan('notes:delete-archived')
        ->expectsOutput('Deleted 1 archived notes for good.')
        ->assertSuccessful();

    expect(Note::withTrashed()->pluck('id')->all())->toEqualCanonicalizing([$recent->id, $kept->id])
        ->and(Solution::query()->count())->toBe(0);
});

it('runs every day', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'notes:delete-archived'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 0 * * *');
});
