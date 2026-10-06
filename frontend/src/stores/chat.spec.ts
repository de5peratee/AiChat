import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';

const mocks = vi.hoisted(() => ({
  post: vi.fn(),
  get: vi.fn(),
  patch: vi.fn(),
  del: vi.fn(),
  streamCallbacks: null as null | {
    onDelta: (d: string) => void;
    onDone: () => void;
    onError?: (message: string, code?: string) => void;
  },
  streamClientId: '' as string,
  closeStream: vi.fn(),
}));

vi.mock('@/api/client', () => ({
  api: { post: mocks.post, get: mocks.get, patch: mocks.patch, delete: mocks.del },
  apiErrorMessage: () => 'ошибка',
  errorCode: () => '',
}));

vi.mock('@/composables/useChatStream', () => ({
  openChatStream: (
    _chatId: number,
    clientId: string,
    callbacks: { onDelta: (d: string) => void; onDone: () => void; onError?: (message: string, code?: string) => void },
  ) => {
    mocks.streamCallbacks = callbacks;
    mocks.streamClientId = clientId;
    return { close: mocks.closeStream };
  },
}));

import { useChatStore } from '@/stores/chat';

function userMessage(id: number, clientId: string, content: string) {
  return {
    id,
    chat_id: 1,
    role: 'user',
    content,
    status: 'done',
    parent_id: null,
    variant_index: 0,
    variants_count: null,
    rating: null,
    model_used: null,
    client_message_id: clientId,
    created_at: '2026-10-05T00:00:00+00:00',
  };
}

describe('chat store: очередь отправки во время стрима', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
    mocks.get.mockResolvedValue({ data: { data: [] } });
  });

  it('сообщение во время стрима встаёт в очередь и уходит после done', async () => {
    mocks.post.mockResolvedValueOnce({ data: { data: userMessage(1, 'uuid-1', 'Первое') } });
    const store = useChatStore();
    store.current = { id: 1, title: 'Чат' } as never;

    await store.sendMessage('Первое');
    expect(mocks.post).toHaveBeenCalledTimes(1);
    expect(store.isStreaming).toBe(true);

    await store.sendMessage('Второе');
    expect(store.queue).toHaveLength(1);
    expect(mocks.post).toHaveBeenCalledTimes(1); // не отправлено параллельно

    mocks.post.mockResolvedValueOnce({ data: { data: userMessage(2, mocks.streamClientId, 'Второе') } });
    await store.finishStream(mocks.streamClientId);

    expect(store.queue).toHaveLength(0);
    expect(mocks.post).toHaveBeenCalledTimes(2);
    expect(mocks.post).toHaveBeenLastCalledWith('/chats/1/messages', expect.objectContaining({ content: 'Второе' }));
    expect(store.isStreaming).toBe(true); // вторая генерация стартовала
  });

  it('deleteChat удаляет чат из списка и очищает текущий', async () => {
    mocks.del.mockResolvedValue({ data: null });
    const store = useChatStore();
    store.chats = [{ id: 1, title: 'Первый' }, { id: 2, title: 'Второй' }] as never;
    store.current = { id: 1, title: 'Первый' } as never;
    store.messages = [{ id: 10 }] as never;

    await store.deleteChat(1);

    expect(mocks.del).toHaveBeenCalledWith('/chats/1');
    expect(store.chats.map((c) => c.id)).toEqual([2]);
    expect(store.current).toBeNull();
    expect(store.messages).toEqual([]);
  });

  it('дельты стрима накапливаются по client_message_id', async () => {
    vi.useFakeTimers();
    mocks.post.mockResolvedValueOnce({ data: { data: userMessage(1, 'uuid-1', 'Привет') } });
    const store = useChatStore();
    store.current = { id: 1, title: 'Чат' } as never;

    await store.sendMessage('Привет');
    mocks.streamCallbacks?.onDelta('Туман ');
    mocks.streamCallbacks?.onDelta('сгущается');

    // Текст выводится постепенно: сначала в буфере, затем «печатается».
    expect(store.streaming?.pending).toBe('Туман сгущается');
    vi.advanceTimersByTime(500);
    expect(store.streaming?.text).toBe('Туман сгущается');
    expect(store.streaming?.clientMessageId).toBe(mocks.streamClientId);
    vi.useRealTimers();
  });
});

describe('chat store: повтор при ошибке', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
    mocks.get.mockResolvedValue({ data: { data: [] } });
  });

  it('не ушедшее сообщение остаётся с пометкой failed и повторяется', async () => {
    mocks.post.mockRejectedValueOnce(new Error('down'));
    const store = useChatStore();
    store.current = { id: 1, title: 'Чат' } as never;

    await store.sendMessage('Привет');
    const failed = store.messages.find((m) => m.role === 'user');
    expect(failed?.status).toBe('failed');
    expect(store.isStreaming).toBe(false);

    mocks.post.mockResolvedValueOnce({ data: { data: userMessage(1, failed?.client_message_id ?? '', 'Привет') } });
    await store.retrySend(failed?.client_message_id ?? '');

    expect(mocks.post).toHaveBeenCalledTimes(2);
    expect(store.messages.find((m) => m.role === 'user')?.status).toBe('done');
    expect(store.isStreaming).toBe(true);
  });

  it('ошибка стрима завершает генерацию (текст показывается из friendly-маппера)', async () => {
    vi.useFakeTimers();
    mocks.post.mockResolvedValueOnce({ data: { data: userMessage(1, 'uuid-1', 'Привет') } });
    const store = useChatStore();
    store.current = { id: 1, title: 'Чат' } as never;

    await store.sendMessage('Привет');
    expect(store.isStreaming).toBe(true);

    mocks.streamCallbacks?.onError?.('LLM circuit breaker is open.');
    await Promise.resolve();
    expect(store.isStreaming).toBe(false);
    vi.useRealTimers();
  });
});

describe('chat store: асинхронные операции', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
    mocks.get.mockResolvedValue({ data: { data: [] } });
  });

  it('regenerate создаёт операцию и закрывает её по WS-событию', async () => {
    mocks.post.mockResolvedValueOnce({ data: { data: { operation_id: 'op-1', status: 'queued' } } });
    const store = useChatStore();
    store.current = { id: 1, title: 'Чат' } as never;

    await store.regenerate(5);

    expect(mocks.post).toHaveBeenCalledWith('/messages/5/regenerate', { operation_id: expect.any(String) });
    expect(store.activeOperations).toHaveLength(1);

    store.applyOperationUpdate({
      operation_id: 'op-1', chat_id: 1, message_id: 5, type: 'regenerate',
      status: 'done', result: null, error: null, created_at: null, updated_at: null,
    });

    expect(store.activeOperations).toHaveLength(0);
    expect(store.failedOperations).toHaveLength(0);
    store.clearOperationTimers();
  });

  it('failed-операция показывает ошибку и повторяет действие', async () => {
    mocks.post.mockResolvedValueOnce({ data: { data: { operation_id: 'op-1', status: 'queued' } } });
    const store = useChatStore();
    store.current = { id: 1 } as never;
    await store.regenerate(5);

    store.applyOperationUpdate({
      operation_id: 'op-1', chat_id: 1, message_id: 5, type: 'regenerate',
      status: 'failed', result: null, error: 'провайдер упал', created_at: null, updated_at: null,
    });
    expect(store.failedOperations).toHaveLength(1);
    expect(store.failedOperations[0].error).toBe('провайдер упал');

    mocks.post.mockResolvedValueOnce({ data: { data: { operation_id: 'op-2', status: 'queued' } } });
    await store.retryOperation('op-1');

    expect(store.failedOperations).toHaveLength(0);
    expect(mocks.post).toHaveBeenCalledTimes(2);
    store.clearOperationTimers();
  });

  it('deleteMessage шлёт DELETE и фиксирует операцию', async () => {
    mocks.del.mockResolvedValueOnce({ data: { data: { operation_id: 'op-d', status: 'queued' } } });
    const store = useChatStore();
    store.current = { id: 1 } as never;

    await store.deleteMessage(9);

    expect(mocks.del).toHaveBeenCalledWith('/messages/9');
    expect(store.activeOperations[0].type).toBe('delete');
    store.clearOperationTimers();
  });

  it('перегенерация стримится в само сообщение (как обычная генерация)', async () => {
    mocks.post.mockResolvedValueOnce({ data: { data: { operation_id: 'op-1', status: 'queued' } } });
    const store = useChatStore();
    store.current = { id: 1 } as never;
    store.messages = [
      userMessage(4, 'uuid-parent', 'Реплика'),
      {
        id: 5,
        chat_id: 1,
        role: 'assistant',
        content: 'Старый ответ',
        status: 'done',
        parent_id: 4,
        variant_index: 0,
        variants_count: 1,
        rating: null,
        model_used: null,
        client_message_id: 'uuid-assistant',
        created_at: '2026-10-05T00:00:00+00:00',
      },
    ] as never;

    await store.regenerate(5);

    // SSE слушает родительское user-сообщение, а текст рисуется в самом ответе.
    expect(mocks.streamClientId).toBe('uuid-parent');
    expect(store.streaming?.assistantMessageId).toBe(5);
    expect(store.streaming?.variantGroupId).toBe(4);

    vi.useFakeTimers();
    mocks.streamCallbacks?.onDelta('Новый ');
    mocks.streamCallbacks?.onDelta('ответ');
    vi.advanceTimersByTime(500);
    expect(store.streaming?.text).toBe('Новый ответ');
    vi.useRealTimers();

    store.clearOperationTimers();
  });
});

describe('chat store: надёжность списка', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('ошибка загрузки выставляет chatsError, retry повторяет запрос', async () => {
    mocks.get.mockRejectedValueOnce(new Error('network'));
    const store = useChatStore();

    await store.loadChats();
    expect(store.chatsError).toBe(true);

    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 1 }], meta: { current_page: 1, last_page: 2, total: 31, per_page: 30 } },
    });
    await store.retryChats();

    expect(store.chatsError).toBe(false);
    expect(store.chats).toHaveLength(1);
    expect(store.chatsMeta.last_page).toBe(2);
  });

  it('loadMoreChats добавляет страницу, не затирая список', async () => {
    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 1 }], meta: { current_page: 1, last_page: 2, total: 2, per_page: 30 } },
    });
    const store = useChatStore();
    await store.loadChats();

    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 2 }], meta: { current_page: 2, last_page: 2, total: 2, per_page: 30 } },
    });
    await store.loadMoreChats();

    expect(store.chats.map((chat) => chat.id)).toEqual([1, 2]);
  });
});

describe('chat store: настройки чата и провайдеры', () => {  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('updateChatSettings патчит чат и обновляет список', async () => {
    mocks.patch.mockResolvedValue({ data: { data: { id: 1, title: 'Новое', provider: 'openrouter' } } });
    const store = useChatStore();
    store.current = { id: 1, title: 'Старое' } as never;
    store.chats = [{ id: 1, title: 'Старое' }] as never;

    await store.updateChatSettings({ title: 'Новое', provider: 'openrouter' });

    expect(mocks.patch).toHaveBeenCalledWith('/chats/1', { title: 'Новое', provider: 'openrouter' });
    expect((store.current as { title: string } | null)?.title).toBe('Новое');
    expect((store.chats[0] as { title: string }).title).toBe('Новое');
  });

  it('loadProviders заполняет каталог и переживает ошибку', async () => {
    mocks.get.mockResolvedValueOnce({
      data: { data: [{ slug: 'fake', name: 'Fake', models: ['fake-model'], default_model: 'fake-model', is_default: true }] },
    });
    const store = useChatStore();
    await store.loadProviders();
    expect(store.providers[0].slug).toBe('fake');

    mocks.get.mockRejectedValueOnce(new Error('down'));
    await store.loadProviders();
    expect(store.providers).toEqual([]);
  });
});

describe('chat store: устойчивость к фоновым сбоям', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('не сбрасывает уже загруженный список при сбое фонового обновления', async () => {
    mocks.get.mockRejectedValueOnce(new Error('429'));
    const store = useChatStore();
    store.chats = [{ id: 1, title: 'Есть' }] as never;

    await store.loadChats();

    expect(store.chatsError).toBe(false);
    expect(store.chats).toHaveLength(1);
  });

  it('показывает ошибку с сообщением, когда показывать нечего', async () => {
    mocks.get.mockRejectedValueOnce(new Error('network'));
    const store = useChatStore();

    await store.loadChats();

    expect(store.chatsError).toBe(true);
    expect(store.chatsErrorMessage).toBe('ошибка');
  });
});
