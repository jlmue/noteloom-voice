<?php

use App\Contracts\NoteInterpreterFactoryInterface;
use App\Models\User;
use App\Services\Voice\ClaudeNoteInterpreter;
use App\Services\Voice\PlainNoteInterpreter;
use Illuminate\Support\Facades\DB;

const VALID_CLAUDE_API_KEY = 'sk-ant-api03-test_key-0123456789abcdef';

it('sends guests to the login page', function () {
    $this->put(route('claude-api-key.update'))->assertRedirect(route('login'));
});

it('saves the key encrypted and never shows it to the browser', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('claude-api-key.update'), ['api_key' => VALID_CLAUDE_API_KEY])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $stored = DB::table('users')->where('id', $user->id)->value('claude_api_key');

    expect($user->refresh()->claude_api_key)->toBe(VALID_CLAUDE_API_KEY)
        ->and($stored)->not->toContain('sk-ant-')
        ->and($user->toArray())->not->toHaveKey('claude_api_key')
        ->and($user->toArray()['has_claude_api_key'])->toBeTrue();
});

it('removes the key', function () {
    $user = User::factory()->create(['claude_api_key' => VALID_CLAUDE_API_KEY]);

    $this->actingAs($user)->delete(route('claude-api-key.destroy'))->assertRedirect();

    expect($user->refresh()->claude_api_key)->toBeNull()
        ->and($user->toArray()['has_claude_api_key'])->toBeFalse();
});

it('rejects what is no Claude API key', function (mixed $apiKey) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('claude-api-key.update'), ['api_key' => $apiKey])
        ->assertSessionHasErrors('api_key');

    expect($user->refresh()->claude_api_key)->toBeNull();
})->with([
    'nothing' => [''],
    'a list' => [['sk-ant-api03-test_key-0123456789abcdef']],
    'another prefix' => ['sk-proj-0123456789abcdef0123456789'],
    'too short' => ['sk-ant-123'],
    'too long' => ['sk-ant-'.str_repeat('a', 250)],
    'with spaces' => ['sk-ant-api03 test key 0123456789abcdef'],
]);

it('lets Claude write the notes of a user with a key', function () {
    $user = User::factory()->create(['claude_api_key' => VALID_CLAUDE_API_KEY]);

    expect(app(NoteInterpreterFactoryInterface::class)->makeInterpreterFor($user))
        ->toBeInstanceOf(ClaudeNoteInterpreter::class);
});

it('keeps the plain transcript for a user without a key', function () {
    $user = User::factory()->create();

    expect(app(NoteInterpreterFactoryInterface::class)->makeInterpreterFor($user))
        ->toBeInstanceOf(PlainNoteInterpreter::class);
});

it('saves how many searches the daily run may start', function () {
    $user = User::factory()->create();

    expect($user->refresh()->daily_solution_limit)->toBe(5);

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('daily-solution-limit.update'), ['daily_solution_limit' => 12])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    expect($user->refresh()->daily_solution_limit)->toBe(12);
});

it('rejects a daily limit that is none', function (mixed $limit) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('daily-solution-limit.update'), ['daily_solution_limit' => $limit])
        ->assertSessionHasErrors('daily_solution_limit');

    expect($user->refresh()->daily_solution_limit)->toBe(5);
})->with(['nothing' => [null], 'negative' => [-1], 'too many' => [51], 'a fraction' => [2.5], 'text' => ['many']]);
