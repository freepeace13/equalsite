<?php

test('the terms of service page renders for guests with the configured contact', function () {
    config(['services.support.email' => 'help@example.test']);

    $this->get(route('terms'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('terms')
            ->where('contactEmail', 'help@example.test')
        );
});
