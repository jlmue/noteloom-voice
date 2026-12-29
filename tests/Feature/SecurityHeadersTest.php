<?php

use App\Models\User;

it('keeps pages out of frames and only reports script breaches outside production', function () {
    $response = $this->actingAs(User::factory()->create())->get(route('notes.index', ['locale' => 'en']));

    $policy = $response->headers->get('Content-Security-Policy-Report-Only');
    preg_match("/'nonce-([^']+)'/", (string) $policy, $nonce);

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Permissions-Policy', 'microphone=(self), camera=(), geolocation=()')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('Strict-Transport-Security')
        ->assertSee('<script nonce="'.$nonce[1].'">', false);

    expect($policy)->toContain("frame-ancestors 'none'")->toContain("object-src 'none'");
});

it('enforces the content security policy and HTTPS in production', function () {
    app()->instance('env', 'production');

    $response = $this->get(str_replace('http://', 'https://', route('login', ['locale' => 'en'])));

    $response->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');

    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});
