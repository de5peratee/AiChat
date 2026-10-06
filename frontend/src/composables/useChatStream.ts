import { API_BASE, storedToken } from '@/api/client';

export interface StreamCallbacks {
  onDelta: (delta: string) => void;
  onDone: () => void;
  onStopped?: () => void;
  onError?: (message: string, code?: string) => void;
}

export interface StreamHandle {
  close: () => void;
}

/**
 * SSE-чтение через fetch+ReadableStream: EventSource не умеет
 * Authorization-заголовок, а токен в URL не кладём (не течёт в историю/логи).
 * При обрыве — onError, стор добирает состояние polling'ом.
 */
export function openChatStream(chatId: number, clientMessageId: string, callbacks: StreamCallbacks): StreamHandle {
  const controller = new AbortController();
  const token = storedToken();
  const url = `${API_BASE}/api/v1/chats/${chatId}/stream?client_message_id=${encodeURIComponent(clientMessageId)}`;

  void (async () => {
    try {
      const response = await fetch(url, {
        headers: {
          Accept: 'text/event-stream',
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        signal: controller.signal,
      });
      if (!response.ok || !response.body) {
        throw new Error(`stream_${response.status}`);
      }

      const reader = response.body.getReader();
      const decoder = new TextDecoder();
      let buffer = '';
      let event = 'message';

      for (;;) {
        const { value, done } = await reader.read();
        if (done) break;
        buffer += decoder.decode(value, { stream: true });

        const lines = buffer.split('\n');
        buffer = lines.pop() ?? '';
        for (const raw of lines) {
          const line = raw.trimEnd();
          if (line === '') {
            event = 'message';
            continue;
          }
          if (line.startsWith(':')) continue; // heartbeat
          if (line.startsWith('event:')) {
            event = line.slice(6).trim();
            continue;
          }
          if (!line.startsWith('data:')) continue;

          const data = line.slice(5).trim();
          if (event === 'error') {
            // Бэкенд шлёт JSON {code,message} — отдаём чистый текст, а не сырую строку.
            let message = data || 'stream_error';
            let code: string | undefined;
            try {
              const parsed = JSON.parse(data) as { code?: string; message?: string };
              code = typeof parsed.code === 'string' ? parsed.code : undefined;
              if (typeof parsed.message === 'string' && parsed.message !== '') message = parsed.message;
            } catch {
              // не-JSON — оставляем как есть
            }
            callbacks.onError?.(message, code);
            return;
          }
          if (event === 'stopped') {
            callbacks.onStopped?.();
            return;
          }
          if (data === '[DONE]') {
            callbacks.onDone();
            return;
          }
          try {
            const parsed = JSON.parse(data) as { delta?: string };
            if (parsed.delta) callbacks.onDelta(parsed.delta);
          } catch {
            // keep-alive/мусорные строки игнорируем
          }
        }
      }
      callbacks.onDone();
    } catch (error) {
      if ((error as Error).name !== 'AbortError') {
        callbacks.onError?.((error as Error).message || 'stream_failed');
      }
    }
  })();

  return { close: () => controller.abort() };
}
