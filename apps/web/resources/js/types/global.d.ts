import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            pageCap: number;
            sourceUrl: string;
            canRegister: boolean;
            canResetPassword: boolean;
            [key: string]: unknown;
        };
    }
}
