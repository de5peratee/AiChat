import { computed, reactive, ref } from 'vue';
import { defineStore } from 'pinia';
import { api, apiErrorMessage, errorCode } from '@/api/client';
import { openChatStream, type StreamHandle } from '@/composables/useChatStream';
import { friendlyGenerationError } from '@/lib/llmErrors';
import { useUiStore } from '@/stores/ui';
import type {
  Chat,
  ChatMessage,
  LocationEvent,
  MemoryPin,
  AiProvider,
  MessageOperation,
  MessageOperationStatus,
  MessageVariant,
  Paginated,
} from '@/api/types';

interface PendingMessage {
  content: string;
  clientMessageId: string;
}

interface StreamingState {
  clientMessageId: string;
  /** Показанный (уже «напечатанный») текст. */
  text: string;
  /** Полученные, но ещё не показанные дельты — для постепенного вывода. */
  pending: string;
  assistantMessageId: number | null;
  /** Для перегенерации: id user-сообщения (ключ группы вариантов). */
  variantGroupId: number | null;
  /** Стрим завершился на сервере — дожимаем буфер и финализируем. */
  done: boolean;
  /** Пользователь нажал Stop. */
  stopping: boolean;
}

const REDUCED_MOTION = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true;

export const useChatStore = defineStore('chat', () => {
  const ui = useUiStore();

  const chats = ref<Chat[]>([]);
  const chatsLoading = ref(false);
  const chatsError = ref(false);
  const chatsErrorMessage = ref('');
  const chatsMeta = reactive({ current_page: 1, last_page: 1, total: 0, per_page: 30 });
  const current = ref<Chat | null>(null);
  const messages = ref<ChatMessage[]>([]);
  const messagesLoading = ref(false);
  const messagesError = ref(false);
  const messagesErrorMessage = ref('');
  const streaming = ref<StreamingState | null>(null);
  const queue = ref<PendingMessage[]>([]);
  const locationEvents = ref<LocationEvent[]>([]);
  const pins = ref<MemoryPin[]>([]);
  const summary = ref<string | null>(null);
  const variants = reactive<Record<number, MessageVariant[]>>({});
  const selectedVariant = reactive<Record<number, number>>({});
  const usage = ref<{ used: number; limit: number | null; plan: string } | null>(null);
  const providers = ref<AiProvider[]>([]);

  let streamHandle: StreamHandle | null = null;
  let revealTimer: number | undefined;

  /** Постепенный вывод: базовый темп ~125 симв/с + разгон при большом буфере. */
  function scheduleReveal(delay = 24): void {
    if (revealTimer !== undefined) return;
    revealTimer = window.setTimeout(() => {
      revealTimer = undefined;
      revealStep();
    }, delay);
  }

  function revealStep(): void {
    const state = streaming.value;
    if (!state) return;

    if (state.pending !== '') {
      const take = Math.max(1, Math.min(state.pending.length, 3 + Math.floor(state.pending.length / 18)));
      state.text += state.pending.slice(0, take);
      state.pending = state.pending.slice(take);
    }

    if (state.done && state.pending === '') {
      void finishStream(state.clientMessageId);

      return;
    }

    scheduleReveal();
  }

  function clearReveal(): void {
    if (revealTimer !== undefined) {
      window.clearTimeout(revealTimer);
      revealTimer = undefined;
    }
  }

  /** Не ушедшие сообщения (client_message_id → payload) — для кнопки «Повторить». */
  const failedSends = new Map<string, PendingMessage>();
  /** Для каких сообщений уже пробовали авто-повтор генерации (одна попытка). */
  const autoRetried = new Set<string>();

  const isStreaming = computed(() => streaming.value !== null);

  async function loadChats(archived = false, worldId?: number, page = 1): Promise<void> {
    chatsLoading.value = true;
    if (page === 1) chatsError.value = false;
    try {
      const { data } = await api.get<Paginated<Chat>>('/chats', {
        params: { archived: archived ? 1 : 0, world_id: worldId, page, per_page: 30 },
      });
      chats.value = page > 1 ? [...chats.value, ...data.data] : data.data;
      Object.assign(chatsMeta, data.meta);
      chatsError.value = false;
      chatsErrorMessage.value = '';
    } catch (error) {
      // фоновый сбой (realtime/стриминг) не должен «обнулять» уже
      // загруженный список — показываем ошибку только когда показывать нечего.
      if (!chats.value.length) {
        chatsError.value = true;
        chatsErrorMessage.value = apiErrorMessage(error);
      }
    } finally {
      chatsLoading.value = false;
    }
  }

  async function retryChats(): Promise<void> {
    await loadChats(false, undefined, 1);
  }

  async function loadMoreChats(): Promise<void> {
    if (chatsMeta.current_page < chatsMeta.last_page) {
      await loadChats(false, undefined, chatsMeta.current_page + 1);
    }
  }

  /** Каталог включённых провайдеров для селектора. */
  async function loadProviders(): Promise<void> {
    try {
      const { data } = await api.get<{ data: AiProvider[] }>('/ai/providers');
      providers.value = data.data;
    } catch {
      providers.value = [];
    }
  }

  /** Настройки чата: название, провайдер, модель, стратегия контекста, параметры генерации. */
  async function updateChatSettings(payload: {
    title?: string;
    provider?: string | null;
    model?: string | null;
    prompt_template_id?: number | null;
    temperature?: number;
    top_p?: number;
    max_tokens?: number;
    context?: Record<string, unknown>;
  }): Promise<void> {
    if (!current.value) return;
    try {
      const { data } = await api.patch<{ data: Chat }>(`/chats/${current.value.id}`, payload);
      current.value = data.data;
      const index = chats.value.findIndex((item) => item.id === data.data.id);
      if (index >= 0) chats.value[index] = data.data;
      ui.toast('Чат обновлён', 'success');
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
      throw error;
    }
  }

  /** Создание чата с применением модели по умолчанию из настроек. */
  async function createChat(payload: {
    world_id: number;
    persona_id?: number | null;
    prompt_template_id?: number | null;
    model?: string | null;
  }): Promise<Chat> {
    const body = { ...payload };
    if (body.model === undefined && ui.defaultModel) body.model = ui.defaultModel;
    const { data } = await api.post<{ data: Chat }>('/chats', body);
    return data.data;
  }

  async function searchChats(query: string): Promise<Chat[]> {
    if (query.trim().length < 2) return [];
    const { data } = await api.get<{ data: Chat[] }>('/chats/search', { params: { q: query } });
    return data.data;
  }

  async function openChat(id: number): Promise<void> {
    stopStream();
    messagesError.value = false;
    try {
      const [{ data }] = await Promise.all([
        api.get<{ data: Chat }>(`/chats/${id}`),
        loadProviders(),
      ]);
      current.value = data.data;
      if (data.data.provider_reset) {
        const effective = data.data.provider ?? providers.value.find((p) => p.is_default)?.slug ?? 'базовый';
        ui.toast(`Провайдер отключён — переключили на ${effective}`, 'error');
      }
    } catch (error) {
      messagesError.value = true;
      messagesErrorMessage.value = apiErrorMessage(error);
      return;
    }
    await loadMessages(id);
    await Promise.all([loadPins(), loadSummary(), loadLocationHistory(), loadUsage()]);
  }

  async function loadMessages(id: number): Promise<void> {
    messagesLoading.value = true;
    try {
      const { data } = await api.get<{ data: ChatMessage[] }>(`/chats/${id}/messages`, { params: { per_page: 100 } });
      messages.value = data.data;
      messagesError.value = false;
      messagesErrorMessage.value = '';
    } catch (error) {
      // При фоновом обновлении не теряем уже показанную историю.
      if (!messages.value.length) {
        messagesError.value = true;
        messagesErrorMessage.value = apiErrorMessage(error);
      }
    } finally {
      messagesLoading.value = false;
    }
  }

  async function retryMessages(): Promise<void> {
    if (current.value) await loadMessages(current.value.id);
  }

  /** Отправка с optimistic-UI и очередью во время стрима. */
  async function sendMessage(content: string): Promise<void> {
    if (!current.value || content.trim() === '') return;
    const payload: PendingMessage = { content: content.trim(), clientMessageId: crypto.randomUUID() };

    if (isStreaming.value) {
      queue.value.push(payload);
      return;
    }
    await dispatchSend(payload);
  }

  async function dispatchSend(payload: PendingMessage): Promise<void> {
    if (!current.value) return;
    const existing = messages.value.findIndex((m) => m.client_message_id === payload.clientMessageId);
    if (existing === -1) {
      const optimistic: ChatMessage = {
        id: -Date.now(),
        chat_id: current.value.id,
        role: 'user',
        content: payload.content,
        status: 'sending',
        parent_id: null,
        variant_index: 0,
        variants_count: null,
        rating: null,
        model_used: null,
        client_message_id: payload.clientMessageId,
        created_at: new Date().toISOString(),
      };
      messages.value.push(optimistic);
    } else {
      messages.value[existing] = { ...messages.value[existing], status: 'sending', error: null };
    }

    try {
      const { data } = await api.post<{ data: ChatMessage }>(`/chats/${current.value.id}/messages`, {
        content: payload.content,
        client_message_id: payload.clientMessageId,
      });
      const index = messages.value.findIndex((m) => m.client_message_id === payload.clientMessageId);
      if (index !== -1) messages.value[index] = data.data;
      failedSends.delete(payload.clientMessageId);
      startStream(payload.clientMessageId);
    } catch (error) {
      // NSFW-gate (023): модалка 18+, после подтверждения действие повторяется
      if (errorCode(error) === 'AGE_CONFIRMATION_REQUIRED') {
        const gateIndex = messages.value.findIndex((m) => m.client_message_id === payload.clientMessageId);
        if (gateIndex !== -1) messages.value.splice(gateIndex, 1);
        ui.openAgeGate(async () => {
          await dispatchSend(payload);
        });
        return;
      }
      // Не убираем сообщение: помечаем failed, чтобы из UI можно было повторить.
      const index = messages.value.findIndex((m) => m.client_message_id === payload.clientMessageId);
      if (index !== -1) {
        messages.value[index] = { ...messages.value[index], status: 'failed', error: apiErrorMessage(error) };
      }
      failedSends.set(payload.clientMessageId, payload);
      ui.toast('Сообщение не отправилось — можно повторить.', 'error');
    }
  }

  /** Повторная отправка не ушедшего сообщения (кнопка в пузыре). */
  async function retrySend(clientMessageId: string): Promise<void> {
    const payload = failedSends.get(clientMessageId);
    if (!payload) return;
    failedSends.delete(clientMessageId);
    await dispatchSend(payload);
  }

  async function loadUsage(): Promise<void> {
    try {
      const { data } = await api.get<{ data: { used: number; limit: number | null; plan: string } }>('/chats/usage');
      usage.value = data.data;
    } catch {
      usage.value = null;
    }
  }

  function startStream(clientMessageId: string, assistantMessageId: number | null = null, variantGroupId: number | null = null): void {
    if (!current.value) return;
    clearReveal();
    streaming.value = {
      clientMessageId,
      text: '',
      pending: '',
      assistantMessageId,
      variantGroupId,
      done: false,
      stopping: false,
    };
    streamHandle = openChatStream(current.value.id, clientMessageId, {
      onDelta(delta) {
        const state = streaming.value;
        if (!state || state.clientMessageId !== clientMessageId) return;
        if (REDUCED_MOTION) {
          state.text += delta;

          return;
        }
        state.pending += delta;
        scheduleReveal();
      },
      onDone: () => {
        const state = streaming.value;
        if (!state || state.clientMessageId !== clientMessageId) return;
        if (REDUCED_MOTION) {
          void finishStream(clientMessageId);

          return;
        }
        state.done = true;
        scheduleReveal();
      },
      onStopped: () => {
        const state = streaming.value;
        if (!state || state.clientMessageId !== clientMessageId) return;
        if (REDUCED_MOTION) {
          void finishStream(clientMessageId);

          return;
        }
        state.done = true;
        scheduleReveal();
      },
      onError(message) {
        ui.toast(friendlyGenerationError(message), 'error');
        void finishStream(clientMessageId).then(() => scheduleAutoRetry(clientMessageId));
      },
    });
  }

  /** Одна автоматическая повторная генерация после сбоя (кроме случая с очередью). */
  function scheduleAutoRetry(clientMessageId: string): void {
    if (autoRetried.has(clientMessageId) || queue.value.length) return;
    autoRetried.add(clientMessageId);
    window.setTimeout(() => {
      if (isStreaming.value) return;
      const failed = [...messages.value]
        .reverse()
        .find((m) => m.role === 'assistant' && m.status === 'failed');
      if (failed) void regenerate(failed.id);
    }, 2500);
  }

  async function togglePin(id: number): Promise<void> {
    const { data } = await api.post<{ data: { is_pinned: boolean } }>(`/chats/${id}/pin`);
    const pinned = data.data.is_pinned;
    const index = chats.value.findIndex((c) => c.id === id);
    if (index !== -1) chats.value[index] = { ...chats.value[index], is_pinned: pinned };
    if (current.value?.id === id) current.value = { ...current.value, is_pinned: pinned };
    ui.toast(pinned ? 'Чат закреплён' : 'Чат откреплён', 'success');
  }

  async function deleteChat(id: number): Promise<void> {
    await api.delete(`/chats/${id}`);
    chats.value = chats.value.filter((c) => c.id !== id);

    if (current.value?.id === id) {
      stopStream();
      current.value = null;
      messages.value = [];
      pins.value = [];
      locationEvents.value = [];
      summary.value = null;
    }

    ui.toast('Чат удалён', 'success');
  }

  async function finishStream(clientMessageId: string): Promise<void> {
    if (streaming.value?.clientMessageId !== clientMessageId) return;
    const { variantGroupId } = streaming.value;
    clearReveal();
    streamHandle?.close();
    streamHandle = null;
    streaming.value = null;
    if (current.value) await loadMessages(current.value.id);
    if (variantGroupId !== null) {
      delete variants[variantGroupId];
      const list = await loadVariants(variantGroupId, variantGroupId);
      if (list.length) selectedVariant[variantGroupId] = list[list.length - 1].id;
    }
    await Promise.all([loadUsage(), loadChats()]);
    await flushQueue();
  }

  async function flushQueue(): Promise<void> {
    const next = queue.value.shift();
    if (next) await dispatchSend(next);
  }

  function stopStream(): void {
    clearReveal();
    streamHandle?.close();
    streamHandle = null;
    streaming.value = null;
  }

  async function stopGeneration(): Promise<void> {
    const state = streaming.value;
    if (!current.value || !state) return;
    state.stopping = true;
    const clientMessageId = state.clientMessageId;

    try {
      await api.post(`/chats/${current.value.id}/stop`);
    } catch {
      // даже если запрос не прошёл — ниже сработает локальный форс-финал
    }

    // Гарантия отклика: если сервер не завершил поток за ~2.5с, финализируем сами.
    window.setTimeout(() => {
      const currentState = streaming.value;
      if (currentState?.clientMessageId === clientMessageId) {
        currentState.text += currentState.pending;
        currentState.pending = '';
        currentState.done = true;
        void finishStream(clientMessageId);
      }
    }, 2500);
  }

  const operations = ref<Record<string, MessageOperation>>({});
  const operationRetries = new Map<string, () => Promise<void>>();
  const operationTimers = new Map<string, number>();

  const activeOperations = computed(() =>
    Object.values(operations.value).filter((op) => op.status === 'queued' || op.status === 'running'),
  );
  const failedOperations = computed(() =>
    Object.values(operations.value).filter((op) => op.status === 'failed'),
  );

  function trackOperation(op: MessageOperation, retry: () => Promise<void>): void {
    operations.value[op.operation_id] = op;
    operationRetries.set(op.operation_id, retry);
    scheduleOperationPoll(op.chat_id, op.operation_id);
  }

  function scheduleOperationPoll(chatId: number, operationId: string, attempt = 0): void {
    const existing = operationTimers.get(operationId);
    if (existing) window.clearTimeout(existing);

    const timer = window.setTimeout(async () => {
      try {
        const { data } = await api.get<{ data: MessageOperation }>(`/chats/${chatId}/operations/${operationId}`);
        applyOperationUpdate(data.data);
        if ((data.data.status === 'queued' || data.data.status === 'running') && attempt < 12) {
          scheduleOperationPoll(chatId, operationId, attempt + 1);
        }
      } catch {
        if (attempt < 12) scheduleOperationPoll(chatId, operationId, attempt + 1);
      }
    }, 2000);

    operationTimers.set(operationId, timer);
  }

  function applyOperationUpdate(op: MessageOperation): void {
    operations.value[op.operation_id] = op;

    if (op.status !== 'done' && op.status !== 'failed') return;

    const timer = operationTimers.get(op.operation_id);
    if (timer) {
      window.clearTimeout(timer);
      operationTimers.delete(op.operation_id);
    }

    if (op.status === 'done') {
      if (current.value && current.value.id === op.chat_id) void loadMessages(op.chat_id);
      void loadChats();
    }
  }

  async function waitForOperation(chatId: number, operationId: string, timeoutMs = 30000): Promise<MessageOperation> {
    const started = Date.now();
    while (Date.now() - started < timeoutMs) {
      const op = operations.value[operationId];
      if (op && (op.status === 'done' || op.status === 'failed')) return op;
      await new Promise((resolve) => window.setTimeout(resolve, 500));
    }

    const { data } = await api.get<{ data: MessageOperation }>(`/chats/${chatId}/operations/${operationId}`);
    applyOperationUpdate(data.data);
    return data.data;
  }

  async function retryOperation(operationId: string): Promise<void> {
    const retry = operationRetries.get(operationId);
    if (!retry) return;
    delete operations.value[operationId];
    operationRetries.delete(operationId);
    await retry();
  }

  function clearOperationTimers(): void {
    operationTimers.forEach((timer) => window.clearTimeout(timer));
    operationTimers.clear();
  }

  async function startOperation(
    messageId: number,
    type: MessageOperation['type'],
    retry: () => Promise<void>,
  ): Promise<MessageOperation | null> {
    const chatId = current.value?.id;
    if (!chatId) return null;

    const operationId = crypto.randomUUID();
    const response = type === 'delete'
      ? await api.delete<{ data: { operation_id: string; status: MessageOperationStatus } }>(`/messages/${messageId}`)
      : await api.post<{ data: { operation_id: string; status: MessageOperationStatus } }>(`/messages/${messageId}/${type}`, { operation_id: operationId });
    const { data } = response;

    const operation: MessageOperation = {
      operation_id: data.data.operation_id,
      chat_id: chatId,
      message_id: messageId,
      type,
      status: data.data.status,
      result: null,
      error: null,
      created_at: null,
      updated_at: null,
    };
    trackOperation(operation, retry);
    return operation;
  }

  async function regenerate(messageId: number): Promise<void> {
    const message = messages.value.find((m) => m.id === messageId);
    const parent = message?.parent_id != null ? messages.value.find((m) => m.id === message.parent_id) : undefined;
    const clientMessageId = parent?.client_message_id;

    try {
      const operation = await startOperation(messageId, 'regenerate', () => regenerate(messageId));
      // Перегенерация стримится в само сообщение — визуально как обычная генерация,
      // без отдельного баннера «Перегенерация».
      if (operation && message && parent && clientMessageId) {
        const groupId = message.parent_id ?? message.id;
        delete variants[groupId];
        startStream(clientMessageId, messageId, groupId);
      }
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
    }
  }

  async function editMessage(messageId: number, content: string): Promise<void> {
    const clientMessageId = crypto.randomUUID();
    await api.post(`/messages/${messageId}/edit`, { content, client_message_id: clientMessageId });
    if (current.value) {
      await loadMessages(current.value.id);
      startStream(clientMessageId);
    }
  }

  async function rateMessage(messageId: number, value: 1 | -1): Promise<void> {
    try {
      const { data } = await api.post<{ data: ChatMessage }>(`/messages/${messageId}/rate`, { value });
      patchMessage(data.data);
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
    }
  }

  async function unrateMessage(messageId: number): Promise<void> {
    try {
      const { data } = await api.delete<{ data: ChatMessage }>(`/messages/${messageId}/rate`);
      patchMessage(data.data);
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
    }
  }

  async function deleteMessage(messageId: number): Promise<void> {
    try {
      await startOperation(messageId, 'delete', () => deleteMessage(messageId));
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
    }
  }

  async function forkMessage(messageId: number): Promise<number> {
    const operation = await startOperation(messageId, 'fork', async () => { await forkMessage(messageId); });
    if (!operation) throw new Error('Нет активного чата');

    const finished = await waitForOperation(operation.chat_id, operation.operation_id);
    if (finished.status === 'failed') {
      ui.toast(finished.error ?? 'Не удалось создать форк', 'error');
      throw new Error(finished.error ?? 'fork failed');
    }

    const newChatId = Number((finished.result as { chat_id?: number } | null)?.chat_id ?? 0);
    if (!newChatId) throw new Error('Форк не создан');

    return newChatId;
  }

  /** Свайпы: все варианты цепочки + выбор отображаемого. */
  async function loadVariants(messageId: number, groupId: number): Promise<MessageVariant[]> {
    if (variants[groupId]) return variants[groupId];
    const { data } = await api.get<{ data: MessageVariant[] }>(`/messages/${messageId}/variants`);
    variants[groupId] = data.data;
    return data.data;
  }

  /** Выбор ветки: сообщаем бэкенду, он инвалидирует поздние сообщения и делает вариант активным. */
  async function selectVariant(groupId: number, variantId: number): Promise<void> {
    try {
      await api.post(`/messages/${variantId}/select-variant`);
      selectedVariant[groupId] = variantId;
      if (current.value) await loadMessages(current.value.id);
      delete variants[groupId];
      const list = await loadVariants(variantId, groupId);
      if (list.some((v) => v.id === variantId)) selectedVariant[groupId] = variantId;
    } catch (error) {
      ui.toast(apiErrorMessage(error), 'error');
    }
  }

  function displayedVariant(message: ChatMessage): MessageVariant | null {
    const groupId = message.parent_id ?? message.id;
    const list = variants[groupId];
    if (!list?.length) return null;
    const selected = selectedVariant[groupId];
    return list.find((v) => v.id === selected) ?? null;
  }

  async function exportChat(): Promise<void> {
    if (!current.value) return;
    const { data } = await api.get<{ data: unknown }>(`/chats/${current.value.id}/export`);
    const blob = new Blob([JSON.stringify(data.data, null, 2)], { type: 'application/json' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `chat-${current.value.id}.json`;
    link.click();
    URL.revokeObjectURL(link.href);
  }

  async function importChat(worldId: number, payload: unknown): Promise<Chat> {
    const { data } = await api.post<{ data: Chat }>('/chats/import', { world_id: worldId, payload });
    return data.data;
  }

  async function shareChat(): Promise<{ token: string; url: string }> {
    if (!current.value) throw new Error('Нет активного чата');
    const { data } = await api.post<{ data: { token: string; url: string } }>(`/chats/${current.value.id}/share`);
    return data.data;
  }

  async function moveToLocation(locationId: number): Promise<void> {
    if (!current.value) return;
    await api.post(`/chats/${current.value.id}/move`, { location_id: locationId });
    await openChat(current.value.id);
  }

  async function loadLocationHistory(): Promise<void> {
    if (!current.value) return;
    const { data } = await api.get<{ data: LocationEvent[] }>(`/chats/${current.value.id}/location-history`);
    locationEvents.value = data.data;
  }

  async function loadPins(): Promise<void> {
    if (!current.value) return;
    const { data } = await api.get<{ data: MemoryPin[] }>(`/chats/${current.value.id}/pins`);
    pins.value = data.data;
  }

  async function addPin(content: string): Promise<void> {
    await api.post(`/chats/${current.value?.id}/pins`, { content });
    await loadPins();
  }

  async function deletePin(id: number): Promise<void> {
    await api.delete(`/chats/${current.value?.id}/pins/${id}`);
    await loadPins();
  }

  async function loadSummary(): Promise<void> {
    if (!current.value) return;
    const { data } = await api.get<{ data: { summary: string | null } }>(`/chats/${current.value.id}/summary`);
    summary.value = data.data.summary;
  }

  async function updateSummary(text: string): Promise<void> {
    await api.patch(`/chats/${current.value?.id}/summary`, { summary: text });
    summary.value = text;
  }

  function applyRealtimeCompletion(message: ChatMessage): void {
    void loadChats();
    if (!current.value || message.chat_id !== current.value.id) return;
    if (streaming.value) return; // SSE уже рисует — не дублируем
    void loadMessages(current.value.id);
  }

  function applyLocationChange(location: { id: number; name: string } | null, fromName: string | null): void {
    if (current.value && location) {
      current.value = { ...current.value, current_location: { id: location.id, name: location.name } };
      ui.toast(fromName ? `Вы переместились: ${fromName} → ${location.name}` : `Локация: ${location.name}`, 'success');
    }
  }

  /** Обновление саммари из realtime-события (без прямого ковыряния state). */
  function setSummary(text: string): void {
    summary.value = text;
  }

  function patchMessage(updated: ChatMessage): void {
    const index = messages.value.findIndex((m) => m.id === updated.id);
    if (index !== -1) messages.value[index] = updated;
  }

  return {
    chats, chatsLoading, chatsError, chatsErrorMessage, chatsMeta, current, messages, messagesLoading, messagesError, messagesErrorMessage, streaming, queue, isStreaming, providers,
    locationEvents, pins, summary, variants, selectedVariant, usage,
    loadChats, searchChats, openChat, loadMessages, sendMessage, retrySend, stopGeneration, regenerate, editMessage, rateMessage, unrateMessage, deleteMessage, forkMessage,
    loadVariants, selectVariant, displayedVariant, exportChat, importChat, shareChat,
    moveToLocation, loadLocationHistory, loadPins, addPin, deletePin, loadSummary, updateSummary,
    applyRealtimeCompletion, applyLocationChange, setSummary, stopStream, finishStream, togglePin, deleteChat,
    operations, activeOperations, failedOperations, applyOperationUpdate, retryOperation, clearOperationTimers,
    retryChats, loadMoreChats, retryMessages, loadProviders, updateChatSettings, createChat,
  };
});