import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
  interface Window {
    Pusher: typeof Pusher;
  }
}

window.Pusher = Pusher;

export function createEcho(token: string) {
  return new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY ?? 'local-key',
    wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8085),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8085),
    forceTLS: false,
    enabledTransports: ['ws'],
    authEndpoint: `${import.meta.env.VITE_API_URL ?? 'http://localhost:8080'}/api/v1/broadcasting/auth`,
    auth: { headers: { Authorization: `Bearer ${token}` } },
  });
}

export type EchoClient = ReturnType<typeof createEcho>;
