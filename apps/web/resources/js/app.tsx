import { createInertiaApp } from '@inertiajs/react';
import { TooltipProvider } from '@equalsite/ui';
import { Toaster } from '@/components/toaster';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import GuestLayout from '@/layouts/guest-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';
import {
    readClientConfig,
    resolveWebsocketEndpoint,
} from '@/lib/client-config';
import { configureEcho } from '@laravel/echo-react';

const { appName, websocket } = readClientConfig();
const endpoint = resolveWebsocketEndpoint(websocket, window.location);

configureEcho({
    broadcaster: 'pusher',
    key: websocket.key ?? '',
    cluster: websocket.cluster,
    wsHost: endpoint.host,
    wsPort: endpoint.port,
    wssPort: endpoint.port,
    forceTLS: endpoint.secure,
    enabledTransports: ['ws', 'wss'],
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case [
                'welcome',
                'privacy-policy',
                'faq',
                'terms',
                'contact',
                'security',
            ].includes(name):
                return GuestLayout;
            case ['auth/login', 'auth/register'].includes(name):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
