<?php

function webManifest(): array
{
    return json_decode((string) file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
}

it('describes an installable app whose icons all exist', function () {
    $manifest = webManifest();
    $icons = collect($manifest['icons']);

    expect($manifest)->toMatchArray(['name' => 'NoteLoom Voice', 'start_url' => '/', 'display' => 'standalone'])
        ->and($icons->pluck('sizes'))->toContain('192x192', '512x512')
        ->and($icons->pluck('purpose'))->toContain('maskable');

    $icons->each(fn (array $icon) => expect(public_path($icon['src']))->toBeFile());
});

it('links the manifest, theme colour and icons on every page', function () {
    $this->get(route('login', ['locale' => 'en']))
        ->assertOk()
        ->assertSee('<link rel="manifest" href="/manifest.json">', false)
        ->assertSee('name="theme-color"', false)
        ->assertSee('rel="apple-touch-icon"', false);
});

it('ships a service worker whose offline page exists', function () {
    expect((string) file_get_contents(public_path('sw.js')))->toContain("const OFFLINE_URL = '/offline.html'")
        ->and(public_path('offline.html'))->toBeFile();
});
