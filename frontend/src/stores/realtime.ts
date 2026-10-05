import { ref } from 'vue';
import { defineStore } from 'pinia';
import { createEcho, type EchoClient } from '@/composables/useEcho';
import { storedToken } from '@/api/client';
import { useChatStore } from '@/stores/chat';

/**
 * Realtime-подписки (TICKET-018/020): события Reverb → Pinia.
 * Реконнект — Echo сам; после разрыва ChatView делает ресинк (см. README §Reconnect).
 */
export const useRealtimeStore = defineStore('realtime', () => {
  const connected = ref(false);
  let echo: EchoClient | null = null;
  let channel: ReturnType<EchoClient['private']> | null = null;

  function connect(): void {
    if (echo) return;
    const token = storedToken();
    if (!token) return;
    echo = createEcho(token);
    const pusher = echo.connector.pusher as { connection: { bind: (event: string, cb: () => void) => void } };
    pusher.connection.bind('connected', () => {
      connected.value = true;
    });
    pusher.connection.bind('disconnected', () => {
      connected.value = false;
    });
  }

  function subscribeChat(chatId: number, onResync: () => void): void {
    connect();
    if (!echo) return;
    const chat = useChatStore();

    channel = echo.private(`chat.${chatId}`);
    channel
      .listen('.message.completed', (payload: { message: { chat_id: number } & Record<string, unknown> }) => {
        chat.applyRealtimeCompletion(payload.message as never);
      })
      .listen('.location.changed', (payload: { location: { id: number; name: string } | null; from: { id: number } | null }) => {
        chat.applyLocationChange(payload.location, null);
        void chat.loadLocationHistory();
      })
      .listen('.chat.summarized', (payload: { summary: string }) => {
        chat.summary = payload.summary;
      })
      .listen('.message.operation.updated', (payload: import('@/api/types').MessageOperation) => {
        chat.applyOperationUpdate(payload);
      });

    echo.connector.pusher.connection.bind('connected', onResync);
  }

  function unsubscribe(): void {
    if (channel && echo) {
      echo.leave(channel.name);
    }
    channel = null;
  }

  function disconnect(): void {
    unsubscribe();
    echo?.disconnect();
    echo = null;
    connected.value = false;
  }

  return { connected, connect, subscribeChat, unsubscribe, disconnect };
});
