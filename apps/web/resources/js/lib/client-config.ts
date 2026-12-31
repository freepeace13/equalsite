type ClientConfig = {
    appName: string;
    websocket: {
        key: string | null;
        cluster: string;
        host: string | null;
        port: number | null;
        scheme: string | null;
    };
};

/** Reads the settings app.blade.php renders for this instance (see App\Support\ClientConfig). */
export function readClientConfig(): ClientConfig {
    const element = document.getElementById('client-config');

    if (!element?.textContent) {
        throw new Error('Missing #client-config in app.blade.php');
    }

    return JSON.parse(element.textContent) as ClientConfig;
}

/**
 * Where the browser opens its WebSocket. Anything left unset falls back to the
 * page's own origin, which is how compose.prod.yaml serves Soketi.
 */
export function resolveWebsocketEndpoint(
    { host, port, scheme }: ClientConfig['websocket'],
    location: Pick<Location, 'hostname' | 'port' | 'protocol'>,
) {
    const secure = (scheme ?? location.protocol.replace(':', '')) === 'https';
    const sameOriginPort = Number(location.port) || (secure ? 443 : 80);

    return {
        host: host ?? location.hostname,
        port: port ?? (host ? (secure ? 443 : 80) : sameOriginPort),
        secure,
    };
}
