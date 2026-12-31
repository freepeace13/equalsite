<?php

namespace App\Support;

/**
 * Settings the browser needs before React boots, rendered into app.blade.php.
 *
 * These are resolved at request time rather than baked in by Vite, so one
 * prebuilt image works on any domain.
 */
class ClientConfig
{
    /**
     * @return array{appName: string, websocket: array{key: ?string, cluster: string, host: ?string, port: ?int, scheme: ?string}}
     */
    public static function toArray(): array
    {
        $client = config('broadcasting.client');

        return [
            'appName' => config('app.name'),
            'websocket' => [
                'key' => config('broadcasting.connections.pusher.key'),
                'cluster' => config('broadcasting.connections.pusher.options.cluster') ?: 'mt1',
                'host' => $client['host'] ?: null,
                'port' => $client['port'] ? (int) $client['port'] : null,
                'scheme' => $client['scheme'] ?: null,
            ],
        ];
    }
}
