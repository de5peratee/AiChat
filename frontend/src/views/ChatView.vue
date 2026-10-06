<script setup lang="ts">
import { ArrowDown, Brain, Download, Globe2, Link2, MapPin, Pin, Sparkles } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import ChatMessage from '@/components/ChatMessage.vue';
import ThinkingIndicator from '@/components/ThinkingIndicator.vue';
import StreamingMarkdown from '@/components/StreamingMarkdown.vue';
import ChatComposer from '@/components/ChatComposer.vue';
import RightPanel from '@/components/RightPanel.vue';
import MemoryDrawer from '@/components/MemoryDrawer.vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorState from '@/components/ErrorState.vue';
import SkeletonChat from '@/components/SkeletonChat.vue';
import { useAuthStore } from '@/stores/auth';
import { useChatStore } from '@/stores/chat';
import { useWorldsStore } from '@/stores/worlds';
import { useRealtimeStore } from '@/stores/realtime';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import { friendlyGenerationError } from '@/lib/llmErrors';
import type { ChatMessage as ChatMessageType, MessageVariant } from '@/api/types';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const chat = useChatStore();
const worlds = useWorldsStore();
const realtime = useRealtimeStore();
const ui = useUiStore();

const list = ref<HTMLElement | null>(null);
const showDownButton = ref(false);
const memoryOpen = ref(false);
const mobilePanelOpen = ref(false);
const shareOpen = ref(false);
const shareUrl = ref('');
const welcomeDismissed = ref(false);

const chatId = computed(() => Number(route.params.id));
const visibleMessages = computed(() => chat.messages.filter((m) => m.role !== 'system'));
const persona = computed(() => worlds.personas.find((p) => p.id === chat.current?.persona_id) ?? null);
const contextTokens = computed(() => {
  // Серверная оценка сборки с локальным фолбэком
  if (chat.current?.context_estimate) return chat.current.context_estimate.tokens;
  const messagesTokens = chat.messages.reduce((sum, m) => sum + Math.ceil(m.content.length / 4), 0);
  const systemTokens = Math.ceil((chat.current?.prompt_snapshot?.rendered_system.length ?? 0) / 4);
  return messagesTokens + systemTokens;
});
const contextLimit = computed(() => chat.current?.context_estimate?.limit ?? 8192);
const showWelcomeBack = computed(() => {
  if (welcomeDismissed.value || !chat.summary || !chat.current?.last_message_at) return false;
  const pause = Date.now() - new Date(chat.current.last_message_at).getTime();
  return pause > 24 * 3600 * 1000;
});
const quickReplies = computed(() =>
  visibleMessages.value.length <= 1 ? ['Осмотреться', 'Кто здесь?', 'Расскажи о мире'] : [],
);
/** Перегенерация теперь стримится в самом сообщении — отдельный баннер ей не нужен. */
const activeOps = computed(() => chat.activeOperations.filter((op) => op.type !== 'regenerate'));

/** Приятные подписи вместо «ИИ думает» — персона вживается в роль. */
const THINKING_PHRASES = [
  'Герой собирается с мыслями…',
  'Плету нить сюжета…',
  'Вживаюсь в роль…',
  'Раскладываю сцену…',
];
const thinkingPhrase = ref(THINKING_PHRASES[0]);
let thinkingTimer: number | undefined;

function startThinkingRotation(): void {
  window.clearInterval(thinkingTimer);
  let index = 0;
  thinkingTimer = window.setInterval(() => {
    index = (index + 1) % THINKING_PHRASES.length;
    thinkingPhrase.value = THINKING_PHRASES[index];
  }, 2600);
}

onMounted(async () => {
  startThinkingRotation();
  await chat.openChat(chatId.value);
  if (chat.current) {
    void worlds.loadLocations(chat.current.world_id);
    void worlds.loadPersonas(chat.current.world_id);
    void worlds.loadTemplates();
    void worlds.open(chat.current.world_id).catch(() => undefined);
    realtime.subscribeChat(chatId.value, resync);
  }
  await nextTick();
  scrollToBottom();
});

onBeforeUnmount(() => {
  window.clearInterval(thinkingTimer);
  realtime.unsubscribe();
  chat.stopStream();
  chat.clearOperationTimers();
});

const OPERATION_LABELS: Record<string, string> = {
  regenerate: 'Перегенерация ответа',
  fork: 'Создание форка',
  delete: 'Удаление сообщения',
};

function operationLabel(type: string): string {
  return OPERATION_LABELS[type] ?? 'Операция';
}

watch(
  () => route.params.id,
  async (value) => {
    if (!value) return;
    await chat.openChat(Number(value));
    realtime.subscribeChat(Number(value), resync);
    await nextTick();
    scrollToBottom();
  },
);

watch(
  () => chat.streaming?.text.length,
  async () => {
    await nextTick();
    if (!showDownButton.value) scrollToBottom();
  },
);

watch(
  () => chat.messages.length,
  async () => {
    await nextTick();
    if (!showDownButton.value) scrollToBottom(true);
  },
);

function resync(): void {
  if (chat.current) void chat.loadMessages(chat.current.id);
}

function scrollToBottom(smooth = false): void {
  const el = list.value;
  if (!el) return;
  el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
}

function onScroll(): void {
  const el = list.value;
  if (!el) return;
  showDownButton.value = el.scrollHeight - el.scrollTop - el.clientHeight > 160;
}

function variantsFor(message: ChatMessageType): { list: MessageVariant[]; selected: number | null } | null {
  const groupId = message.parent_id ?? message.id;
  const list2 = chat.variants[groupId];
  if (!list2?.length) return null;
  return { list: list2, selected: chat.selectedVariant[groupId] ?? null };
}

async function ensureVariants(message: ChatMessageType): Promise<void> {
  const groupId = message.parent_id ?? message.id;
  if (!chat.variants[groupId] && (message.variants_count ?? 0) > 1) {
    await chat.loadVariants(message.id, groupId);
  }
}

async function updateChat(payload: Record<string, unknown>): Promise<void> {
  if (!chat.current) return;
  try {
    await chat.updateChatSettings(payload as Parameters<typeof chat.updateChatSettings>[0]);
  } catch {
    // store уже показал ошибку
  }
}

async function openShare(): Promise<void> {
  try {
    const share = await chat.shareChat();
    shareUrl.value = `${window.location.origin}/shared/chats/${share.token}`;
    shareOpen.value = true;
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function forkMessage(messageId: number): Promise<void> {
  try {
    const newId = await chat.forkMessage(messageId);
    await chat.loadChats();
    await router.push({ name: 'chat', params: { id: newId } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function copyShare(): Promise<void> {
  await navigator.clipboard.writeText(shareUrl.value);
  ui.toast('Ссылка скопирована', 'success');
}

async function send(content: string): Promise<void> {
  await chat.sendMessage(content);
}

async function togglePinChat(): Promise<void> {
  if (!chat.current) return;
  try {
    await chat.togglePin(chat.current.id);
  } catch {
    ui.toast('Не удалось изменить закрепление.', 'error');
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <div class="flex min-w-0 items-center gap-2">
        <h1 class="truncate text-sm font-semibold">{{ chat.current?.title ?? 'Чат' }}</h1>
        <span v-if="chat.current?.world_title" class="chip hidden sm:inline-flex">{{ chat.current.world_title }}</span>
        <span v-if="chat.current?.current_location" class="hidden items-center gap-1 text-xs text-muted md:inline-flex"><MapPin class="h-3 w-3" /> {{ chat.current.current_location.name }}</span>
      </div>
    </template>

    <div class="flex h-full">
      <section class="relative isolate flex min-w-0 flex-1 flex-col" :data-chat-style="ui.chatStyle">
        <div class="chat-glow" aria-hidden="true" />
        <div class="flex items-center gap-2 border-b border-edge px-3 py-2">
          <div class="flex items-center gap-1.5 text-xs text-muted" :title="`Оценка контекста: ~${contextTokens} / ${contextLimit} токенов`">
            <span>контекст</span>
            <div class="h-1.5 w-24 overflow-hidden rounded-full bg-edge/60">
              <div
                class="h-full"
                :class="contextTokens / contextLimit > 0.8 ? 'bg-amber-400' : 'bg-accent'"
                :style="{ width: `${Math.min(100, (contextTokens / contextLimit) * 100)}%` }"
              />
            </div>
            <span v-if="contextTokens / contextLimit > 0.8">скоро саммари</span>
          </div>
          <span v-if="auth.isPro" class="chip hidden text-xs sm:inline-flex">Pro: без ограничений</span>
          <span
            v-else-if="chat.usage?.limit"
            class="chip hidden text-xs sm:inline-flex"
            :class="chat.usage.used / chat.usage.limit >= 0.8 ? 'text-amber-400' : ''"
          >{{ chat.usage.used }}/{{ chat.usage.limit }} сегодня</span>
          <button class="btn-ghost px-2 py-1 text-xs" :aria-label="chat.current?.is_pinned ? 'Открепить чат' : 'Закрепить чат'" :title="chat.current?.is_pinned ? 'Открепить' : 'Закрепить'" @click="chat.current && togglePinChat()">
            <Pin class="h-3.5 w-3.5" :class="chat.current?.is_pinned ? 'fill-current text-accent' : ''" />
          </button>
          <button class="btn-ghost ml-auto px-2 py-1 text-xs" @click="openShare"><Link2 class="h-3.5 w-3.5" /> Share</button>
          <button class="btn-ghost px-2 py-1 text-xs" @click="chat.exportChat()"><Download class="h-3.5 w-3.5" /> Экспорт</button>
          <button class="btn-ghost px-2 py-1 text-xs" data-tour="memory" @click="memoryOpen = true"><Brain class="h-3.5 w-3.5" /> Память</button>
          <button class="btn-ghost px-2 py-1 text-xs lg:hidden" @click="mobilePanelOpen = true"><Globe2 class="h-3.5 w-3.5" /> Мир</button>
        </div>

        <div
          v-if="chat.current?.provider_reset"
          class="flex items-start gap-2 border-b border-amber-400/40 bg-amber-400/10 px-4 py-2 text-sm"
          role="status"
        >
          <span class="flex-1">Провайдер отключён — переключили на базовый. История сохранена.</span>
          <button class="text-xs text-accent" @click="chat.current && (chat.current.provider_reset = false)">Понятно</button>
        </div>

        <div
          v-if="showWelcomeBack"
          class="flex items-start gap-2 border-b border-accent/30 bg-accent/10 px-4 py-2 text-sm"
          role="status"
        >
          <span class="flex-1">Ранее: {{ (chat.summary ?? '').slice(0, 120) }}…</span>
          <button class="text-xs text-accent" @click="welcomeDismissed = true">Продолжить</button>
        </div>

        <div ref="list" class="min-h-0 flex-1 overflow-y-auto p-4" @scroll="onScroll">
          <SkeletonChat v-if="chat.messagesLoading && !visibleMessages.length" :count="5" />

          <ErrorState
            v-else-if="chat.messagesError"
            title="Сообщения не загрузились"
            :description="chat.messagesErrorMessage || undefined"
            @retry="chat.retryMessages()"
          />

          <EmptyState
            v-else-if="!visibleMessages.length"
            title="Начните историю"
            description="Персона уже ждёт вас — напишите действие или реплику."
            :icon="Sparkles"
          />

          <template v-else>
            <ChatMessage
              v-for="(message, index) in visibleMessages"
              :key="message.id"
              :message="message"
              :grouped="index > 0 && visibleMessages[index - 1].role === message.role"
              :assistant-name="persona?.name ?? chat.current?.world_title ?? undefined"
              :streaming-text="chat.streaming && message.id === chat.streaming.assistantMessageId ? chat.streaming.text : null"
              :variants="variantsFor(message)?.list"
              :selected-variant-id="variantsFor(message)?.selected ?? null"
              @rate="chat.rateMessage(message.id, $event)"
              @unrate="chat.unrateMessage(message.id)"
              @regenerate="chat.regenerate(message.id)"
              @retry="chat.retrySend(message.client_message_id)"
              @edit="chat.editMessage(message.id, $event)"
              @remove="chat.deleteMessage(message.id)"
              @fork="forkMessage(message.id)"
              @select-variant="chat.selectVariant(message.parent_id ?? message.id, $event)"
              @vue:mounted="ensureVariants(message)"
            />
          </template>

          <article v-if="chat.streaming && chat.streaming.assistantMessageId === null" class="flex flex-col items-start animate-fade-up">
            <div class="max-w-[92%] rounded-2xl border border-edge bg-surface px-4 py-3 sm:max-w-[75%]">
              <ThinkingIndicator v-if="!chat.streaming.text" :label="chat.streaming.stopping ? 'останавливаю…' : thinkingPhrase" />
              <StreamingMarkdown v-else :text="chat.streaming.text" />
            </div>
            <p v-if="chat.streaming.stopping" class="mt-1 text-xs text-muted" role="status">останавливаю…</p>
          </article>

          <div v-if="quickReplies.length" class="flex flex-wrap gap-2 pt-2">
            <button v-for="reply in quickReplies" :key="reply" class="btn-ghost text-xs" @click="send(reply)">{{ reply }}</button>
          </div>
        </div>

        <button
          v-if="showDownButton"
          class="absolute bottom-28 left-1/2 -translate-x-1/2 rounded-full border border-edge bg-surface/95 px-3 py-1 text-xs"
          @click="scrollToBottom(true)"
        >
          <ArrowDown class="mr-1 inline h-3.5 w-3.5" />вниз
        </button>

        <div v-if="activeOps.length || chat.failedOperations.length" class="mb-3 space-y-2">
          <div
            v-for="operation in activeOps"
            :key="operation.operation_id"
            class="flex items-center gap-2 rounded-xl border border-edge bg-surface/80 px-3 py-2 text-xs"
          >
            <span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent" />
            <span>{{ operationLabel(operation.type) }}…</span>
          </div>
          <div
            v-for="operation in chat.failedOperations"
            :key="operation.operation_id"
            class="flex items-center justify-between gap-3 rounded-xl border border-red-400/40 bg-red-500/10 px-3 py-2 text-xs"
          >
            <span>{{ operationLabel(operation.type) }} — {{ friendlyGenerationError(operation.error) }}</span>
            <button class="btn btn-sm" @click="chat.retryOperation(operation.operation_id)">Повторить</button>
          </div>
        </div>

        <ChatComposer data-tour="composer" :streaming="chat.isStreaming" :stopping="chat.streaming?.stopping ?? false" :queued-count="chat.queue.length" @send="send" @stop="chat.stopGeneration()" />
      </section>

      <div class="hidden lg:block">
        <RightPanel
          :chat="chat.current"
          :world="worlds.current"
          :persona="persona"
          :locations="worlds.locations"
          :events="chat.locationEvents"
          :templates="worlds.templates"
          @move="chat.moveToLocation($event)"
          @update-model="updateChat($event)"
          @open-memory="memoryOpen = true"
        />
      </div>

      <Teleport to="body">
        <div v-if="mobilePanelOpen" class="fixed inset-0 z-40 flex lg:hidden">
          <button class="flex-1 bg-black/50" aria-label="Закрыть панель" @click="mobilePanelOpen = false" />
          <div class="h-full w-[320px]">
            <RightPanel
              :chat="chat.current"
              :world="worlds.current"
              :persona="persona"
              :locations="worlds.locations"
              :events="chat.locationEvents"
              :templates="worlds.templates"
              @move="chat.moveToLocation($event); mobilePanelOpen = false"
              @update-model="updateChat($event)"
              @open-memory="memoryOpen = true; mobilePanelOpen = false"
            />
          </div>
        </div>
      </Teleport>
    </div>

    <MemoryDrawer
      :pins-limit="auth.entitlements?.pins ?? 30"
      :open="memoryOpen"
      :pins="chat.pins"
      :summary="chat.summary"
      @close="memoryOpen = false"
      @add-pin="chat.addPin($event)"
      @delete-pin="chat.deletePin($event)"
      @save-summary="chat.updateSummary($event)"
    />

    <Teleport to="body">
      <div v-if="shareOpen" class="fixed inset-0 z-50 grid place-items-center bg-black/60 p-4" @mousedown.self="shareOpen = false">
        <div class="card w-full max-w-md p-5">
          <h2 class="font-semibold">Публичная ссылка на диалог</h2>
          <p class="mt-1 text-sm text-muted">Любой, у кого есть ссылка, увидит read-only ленту без служебных данных.</p>
          <div class="mt-3 flex gap-2">
            <input :value="shareUrl" readonly class="input" aria-label="Ссылка на диалог" />
            <button class="btn-primary shrink-0" @click="copyShare()">Копировать</button>
          </div>
          <button class="btn-ghost mt-3 w-full" @click="shareOpen = false">Закрыть</button>
        </div>
      </div>
    </Teleport>
  </AppShell>
</template>
