<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

it('sends guests to the login page', function () {
    $this->post(route('avatar.update'))->assertRedirect(route('login'));
});

it('stores a profile picture and shares its address', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('profile.edit'))
        ->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg', 400, 400)])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $user->refresh();

    Storage::disk('public')->assertExists($user->avatar_path);
    expect($user->avatar)->toBe(Storage::disk('public')->url($user->avatar_path))
        ->and($user->toArray())->toHaveKey('avatar')->not->toHaveKey('avatar_path');
});

it('deletes the old picture when a new one is uploaded', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('old.png', 200, 200)]);
    $oldPath = $user->refresh()->avatar_path;

    $this->actingAs($user)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('new.png', 200, 200)]);

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($user->refresh()->avatar_path);
});

it('removes the profile picture', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg', 200, 200)]);
    $path = $user->refresh()->avatar_path;

    $this->actingAs($user)->delete(route('avatar.destroy'))->assertRedirect();

    Storage::disk('public')->assertMissing($path);
    expect($user->refresh()->avatar)->toBeNull();
});

it('rejects files that are not a suitable picture', function (UploadedFile|string|null $file) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('avatar.update'), ['avatar' => $file])
        ->assertSessionHasErrors('avatar');

    expect($user->refresh()->avatar_path)->toBeNull();
})->with([
    'nothing' => [null],
    'text' => ['hello'],
    'a pdf' => [fn () => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')],
    'a gif' => [fn () => UploadedFile::fake()->image('me.gif', 200, 200)],
    'too small' => [fn () => UploadedFile::fake()->image('tiny.png', 32, 32)],
    'too heavy' => [fn () => UploadedFile::fake()->image('big.jpg', 400, 400)->size(2500)],
    'a script named like a picture' => [fn () => UploadedFile::fake()->create('me.jpg', 10, 'text/x-php')],
]);
