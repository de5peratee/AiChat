<script setup lang="ts">
import { Check, ChevronLeft, ChevronRight, Copy, GitBranch, Pencil, RefreshCw, RotateCw, ThumbsDown, ThumbsUp, Trash2, TriangleAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import MarkdownContent from '@/components/MarkdownContent.vue';
import StreamingMarkdown from '@/components/StreamingMarkdown.vue';
import ThinkingIndicator from '@/components/ThinkingIndicator.vue';
import { friendlyGenerationError } from '@/lib/llmErrors';
import type { ChatMessage, MessageVariant } from '@/api/types';

const props = defineProps<{
  message: ChatMessage;
  streamingText?: string | null;
  variants?: MessageVariant[];
  selectedVariantId?: number | null;
}>();

const emit = defineEmits<{
  rate: [value: 1 | -1];
  unrate: [];
  regenerate: [];
  retry: [];
  edit: [content: string];
  remove: [];
  fork: [];
  selectVariant: [variantId: number];
}>();

const failedText = computed(() => friendlyGenerationError(props.message.error));

const editing = ref(false);
const editDraft = ref('');
const copied = ref(false);

const isUser = computed(() => props.message.role === 'user');
const displayed = computed<MessageVariant | null>(() => {
  if (!props.variants?.length) return null;
  const selected = props.selectedVariantId ?? null;
  return props.variants.find((v) => v.id === selected) ?? props.variants[props.variants.length - 1];
});
const content = computed(() => displayed.value?.content ?? props.message.content);
const activeIndex = computed(() => {
  if (!displayed.value || !props.variants?.length) return 0;
  return props.variants.findIndex((v) => v.id === displayed.value?.id) + 1;
});

async function copy(): Promise<void> {
  await navigator.clipboard.writeText(content.value);
  copied.value = true;
  window.setTimeout(() => (copied.value = false), 1200);
}

function startEdit(): void {
  editDraft.value = props.message.content;
  editing.value = true;
}

function submitEdit(): void {
  if (editDraft.value.trim() === '') return;
  emit('edit', editDraft.value.trim());
  editing.value = false;
}

function swipe(direction: -1 | 1): void {
  if (!props.variants?.length) return;
  const currentIndex = props.variants.findIndex((v) => v.id === displayed.value?.id);
  const next = props.variants[currentIndex + direction];
  if (next) emit('selectVariant', next.id);
}
</script>

<template>
  <article class="group flex flex-col animate-fade-up" :class="isUser ? 'items-end' : 'items-start'">
    <div
      class="max-w-[92%] rounded-2xl border px-4 py-3 sm:max-w-[75%]"
      :class="isUser ? 'border-accent/40 bg-accent/10' : 'border-edge bg-surface'"
    >
      <template v-if="isUser">
        <div v-if="editing" class="edit-box">
          <textarea
            v-model="editDraft"
            class="edit-area"
            rows="3"
            aria-label="Редактировать сообщение"
            @keydown.enter.exact.prevent="submitEdit"
            @keydown.esc="editing = false"
          />
          <div class="mt-2 flex items-center justify-end gap-2">
            <button class="btn-ghost text-xs" @click="editing = false">Отмена</button>
            <button class="btn-primary text-xs" :disabled="editDraft.trim() === ''" @click="submitEdit">Сохранить</button>
          </div>
        </div>
        <div v-else class="whitespace-pre-wrap text-sm leading-relaxed">{{ content }}</div>
      </template>
      <template v-else>
        <ThinkingIndicator
          v-if="streamingText === ''"
          size="sm"
          :label="message.status === 'partial' ? 'продолжаю…' : 'перегенерирую…'"
        />
        <StreamingMarkdown v-else-if="streamingText !== undefined && streamingText !== null" :text="streamingText" />
        <MarkdownContent v-else :content="content" />
        <p v-if="message.status === 'partial'" class="mt-2 text-xs text-amber-400">Ответ остановлен — можно перегенерировать.</p>
      </template>
    </div>

    <div
      v-if="isUser && message.status === 'failed'"
      class="mt-1.5 flex w-full max-w-[92%] flex-wrap items-center gap-2 rounded-xl border border-rose-400/30 bg-rose-500/5 px-2.5 py-1.5 text-xs text-rose-400 sm:max-w-[75%]"
    >
      <TriangleAlert class="h-3.5 w-3.5" />
      <span class="flex-1">Сообщение не отправилось</span>
      <button class="btn btn-sm" @click="emit('retry')"><RotateCw class="h-3.5 w-3.5" /> Повторить</button>
    </div>

    <div
      v-if="!isUser && message.status === 'failed'"
      class="mt-1.5 flex w-full max-w-[92%] flex-wrap items-center gap-2 rounded-xl border border-rose-400/30 bg-rose-500/5 px-2.5 py-1.5 text-xs text-rose-400 sm:max-w-[75%]"
    >
      <TriangleAlert class="h-3.5 w-3.5" />
      <span class="flex-1">{{ failedText }}</span>
      <button class="btn btn-sm" @click="emit('regenerate')"><RotateCw class="h-3.5 w-3.5" /> Повторить</button>
    </div>

    <div
      v-if="streamingText === undefined || streamingText === null"
      data-tour="message-actions"
      class="mt-1 flex flex-wrap items-center gap-1 text-xs text-muted opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100"
    >
      <template v-if="isUser">
        <button class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink" @click="startEdit"><Pencil class="h-3.5 w-3.5" /> edit</button>
        <button class="rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-rose-400" aria-label="Удалить" @click="emit('remove')"><Trash2 class="h-3.5 w-3.5" /></button>
      </template>
      <template v-else>
        <button class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink" @click="copy"><Check v-if="copied" class="h-3.5 w-3.5 text-emerald-500" /><Copy v-else class="h-3.5 w-3.5" />{{ copied ? 'скопировано' : 'copy' }}</button>
        <button
          class="rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink"
          :class="{ 'text-emerald-500': message.rating === 1 }"
          aria-label="Нравится"
          @click="message.rating === 1 ? emit('unrate') : emit('rate', 1)"
        >
          <ThumbsUp class="h-3.5 w-3.5" />
        </button>
        <button
          class="rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink"
          :class="{ 'text-rose-500': message.rating === -1 }"
          aria-label="Не нравится"
          @click="message.rating === -1 ? emit('unrate') : emit('rate', -1)"
        >
          <ThumbsDown class="h-3.5 w-3.5" />
        </button>
        <button class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink" @click="emit('regenerate')"><RefreshCw class="h-3.5 w-3.5" /> regenerate</button>
        <button class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 transition hover:bg-edge/40 hover:text-ink" @click="emit('fork')"><GitBranch class="h-3.5 w-3.5" /> ветка</button>
        <span v-if="variants && variants.length > 1" class="ml-1 inline-flex items-center gap-1">
          <button class="rounded px-1 py-0.5 transition hover:bg-edge/40" aria-label="Предыдущий вариант" @click="swipe(-1)"><ChevronLeft class="h-3.5 w-3.5" /></button>
          <span>{{ activeIndex }}/{{ variants.length }}</span>
          <button class="rounded px-1 py-0.5 transition hover:bg-edge/40" aria-label="Следующий вариант" @click="swipe(1)"><ChevronRight class="h-3.5 w-3.5" /></button>
        </span>
      </template>
    </div>
  </article>
</template>
