<?php

test('the privacy policy page renders for guests with the configured contact', function () {
    config(['services.support.email' => 'help@example.test']);

    $this->get(route('privacy-policy'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('privacy-policy')
            ->where('contactEmail', 'help@example.test')
        );
});
