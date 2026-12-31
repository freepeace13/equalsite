import { useCallback } from 'react';

export type GetInitialsFn = (fullName: string) => string;

export function useInitials(): GetInitialsFn {
    return useCallback((fullName: string): string => {
        const names = fullName.trim().split(' ');
        const first = names[0]?.charAt(0) ?? '';
        const last = names.length > 1 ? (names.at(-1)?.charAt(0) ?? '') : '';

        return `${first}${last}`.toUpperCase();
    }, []);
}
