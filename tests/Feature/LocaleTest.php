<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('serves every page under its locale', function (string $locale) {
    $this->actingAs(User::factory()->create())
        ->get("/{$locale}/notes")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notes/Index')
            ->where('locale', $locale)
            ->where('locales', ['en' => 'English', 'de' => 'Deutsch', 'ru' => 'Русский']));

    expect(app()->getLocale())->toBe($locale);
})->with(['en', 'de', 'ru']);

it('does not know pages in a language it does not speak', function () {
    $this->actingAs(User::factory()->create())->get('/fr/notes')->assertNotFound();
});

it('forwards an address without a locale to the fallback locale', function () {
    $this->get('/notes')->assertRedirect('/en/notes');
    $this->get('/')->assertRedirect('/en');
    $this->get('/login')->assertRedirect('/en/login');
});

it('keeps the query string when it forwards', function () {
    $this->get('/notes?search=dentist')->assertRedirect('/en/notes?search=dentist');
});

it('forwards to the language the user picked', function () {
    $this->withUnencryptedCookie('locale', 'de')->get('/notes')->assertRedirect('/de/notes');
});

it('starts in English whatever the language of the browser', function () {
    $this->withHeader('Accept-Language', 'de-AT,de;q=0.9,en;q=0.8')->get('/notes')->assertRedirect('/en/notes');
});

it('ignores a cookie with a language it does not speak', function () {
    $this->withUnencryptedCookie('locale', 'xx')->get('/notes')->assertRedirect('/en/notes');
});

it('answers a typo with a 404 and not with a redirect', function () {
    $this->get('/no-such-page')->assertNotFound();
});

it('sends guests to the login page in the language of the page', function () {
    $this->get('/de/notes')->assertRedirect('/de/login');
});

it('answers an action in the language of the page it came from', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(url('/de/notes'))
        ->post(route('notes.store'), ['title' => '', 'content' => '', 'is_important' => false])
        ->assertRedirect('/de/notes')
        ->assertSessionHasErrors(['title' => 'Das Feld Titel ist erforderlich.']);
});

it('hands the German texts to the frontend', function () {
    $this->actingAs(User::factory()->create())->get('/de/notes')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('translations.Notes', 'Notizen'));

    $this->actingAs(User::factory()->create())->get('/en/notes')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('translations', []));
});

it('has a text in every other language for every English text the application uses', function (string $locale) {
    $translations = json_decode(file_get_contents(lang_path("{$locale}.json")), true);

    $files = [
        ...glob(resource_path('js/{pages,components,layouts,composables,lib}/{,*/,*/*/}*.{vue,ts}'), GLOB_BRACE),
        ...glob(app_path('{Http,Exceptions,Actions}/{,*/,*/*/}*.php'), GLOB_BRACE),
    ];

    $missing = [];

    foreach ($files as $file) {
        preg_match_all('/(?<![\w$])(?:t|__)\(\s*([\'"`])((?:\\\\.|(?!\1).)+)\1/us', file_get_contents($file), $matches);

        foreach ($matches[2] as $text) {
            $text = stripslashes($text);

            if (! array_key_exists($text, $translations)) {
                $missing[] = basename($file).': '.$text;
            }
        }
    }

    expect($missing)->toBe([]);
})->with(['de', 'ru']);

it('keeps the language lists of the interface and of the notes the same', function () {
    expect(config('translatable.locales'))->toBe(array_keys(config('translation.supported_locales')));
});

it('has the same texts in every language, with the same placeholders', function (string $locale) {
    $german = json_decode(file_get_contents(lang_path('de.json')), true);
    $translations = json_decode(file_get_contents(lang_path("{$locale}.json")), true);

    expect(array_keys($translations))->toEqualCanonicalizing(array_keys($german));

    foreach ($translations as $english => $text) {
        preg_match_all('/:[a-z_]+/', $english, $expected);
        preg_match_all('/:[a-z_]+/', $text, $actual);

        expect($actual[0])->toEqualCanonicalizing($expected[0], "Placeholders of \"{$english}\"");
    }
})->with(['ru']);
