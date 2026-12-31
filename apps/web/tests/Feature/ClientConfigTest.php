<?php

function clientConfigFrom(string $html): array
{
    preg_match('/<script[^>]*id="client-config"[^>]*>(.*?)<\/script>/s', $html, $matches);

    return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
}

test('the page renders this instance\'s name and websocket settings for the browser', function () {
    config([
        'app.name' => 'Acme </script> Audits',
        'broadcasting.connections.pusher.key' => 'instance-key',
        'broadcasting.connections.pusher.secret' => 'never-expose-me',
        'broadcasting.client' => ['host' => 'ws.example.test', 'port' => '8443', 'scheme' => 'https'],
    ]);

    $html = $this->withoutVite()->get(route('home'))->assertOk()->getContent();

    expect(clientConfigFrom($html))
        ->appName->toBe('Acme </script> Audits')
        ->websocket->toMatchArray(['key' => 'instance-key', 'host' => 'ws.example.test', 'port' => 8443, 'scheme' => 'https'])
        ->and($html)->not->toContain('never-expose-me');
});

test('unset websocket settings are null so the browser uses the page origin', function () {
    config(['broadcasting.client' => ['host' => '', 'port' => null, 'scheme' => '']]);

    $html = $this->withoutVite()->get(route('home'))->getContent();

    expect(clientConfigFrom($html)['websocket'])->toMatchArray(['host' => null, 'port' => null, 'scheme' => null]);
});
