<?php

test('the security page renders with the support contact email', function () {
    config(['services.support.email' => 'security@example.test']);

    $this->get(route('security'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('security')
            ->where('contactEmail', 'security@example.test')
        );
});

test('security.txt advertises the contact configured for this instance', function () {
    config(['services.support.email' => 'security@example.test']);

    $response = $this->get('/.well-known/security.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($response->getContent())
        ->toContain('Contact: mailto:security@example.test')
        ->toMatch('/^Expires: \d{4}-\d{2}-\d{2}T/m');
});
