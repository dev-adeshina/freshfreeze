import { useCallback, useEffect, useRef, type DependencyList } from 'react';
import { useConnectionStatus, useEcho } from '@laravel/echo-react';

/**
 * Reverb events are invalidation hints only. Authoritative state is always
 * refetched from the server after an event or a reconnect.
 */
export function useRealtimeRefresh(
    channelName: string,
    eventName: keyof Events & string,
    refresh: () => void,
    dependencies: DependencyList = [],
): void {
    const connectionStatus = useConnectionStatus();
    const previousStatus = useRef(connectionStatus);
    const onEvent = useCallback(() => {
        refresh();
    }, [refresh]);

    useEcho(channelName, eventName, onEvent, [onEvent, ...dependencies], 'private');

    useEffect(() => {
        const wasDisconnected = previousStatus.current !== 'connected';
        previousStatus.current = connectionStatus;

        if (wasDisconnected && connectionStatus === 'connected') {
            refresh();
        }
    }, [connectionStatus, refresh]);
}
