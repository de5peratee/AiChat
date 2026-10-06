<script setup lang="ts">
import { Brain, Sparkles, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import type { MemoryPin } from '@/api/types';

const props = defineProps<{
  open: boolean;
  pins: MemoryPin[];
  summary: string | null;
  pinsLimit?: number;
}>();

const pinsLimit = () => props.pinsLimit ?? 30;
const emit = defineEmits<{
  close: [];
  addPin: [content: string];
  deletePin: [id: number];
  saveSummary: [text: string];
}>();

const newPin = ref('');
const summaryDraft = ref(props.summary ?? '');
const editingSummary = ref(false);

// Саммари подгружается асинхронно после открытия — синхронизируем черновик, если не редактируем.
watch(() => props.summary, (value) => {
  if (!editingSummary.value) summaryDraft.value = value ?? '';
});

function addPin(): void {
  if (props.pins.length >= pinsLimit()) return;
  if (newPin.value.trim() === '') return;
  emit('addPin', newPin.value.trim());
  newPin.value = '';
}

function saveSummary(): void {
  emit('saveSummary', summaryDraft.value);
  editingSummary.value = false;
}
</script>

<template>
  <Teleport to="body">
    <Transition enter-active-class="transition duration-200" enter-from-class="translate-x-full" leave-active-class="transition duration-200" leave-to-class="translate-x-full">
      <div v-if="open" class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-edge bg-surface shadow-2xl">
        <header class="flex items-center justify-between border-b border-edge p-4">
          <h2 class="flex items-center gap-2 font-semibold"><Brain class="h-4 w-4 text-accent" /> Память чата</h2>
          <button class="text-muted transition hover:text-ink" aria-label="Закрыть" @click="emit('close')"><X class="h-4 w-4" /></button>
        </header>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4">
          <section>
            <h3 class="text-xs uppercase tracking-wide text-muted">Пины-факты ({{ pins.length }}/{{ pinsLimit() }})</h3>
            <p v-if="pins.length >= pinsLimit()" class="mt-1 text-xs text-amber-400">
              Достигнут лимит пинов плана — на Pro доступно больше.
            </p>
            <p class="mt-1 text-xs text-muted">Короткие факты всегда попадают в контекст — герой их «помнит».</p>
            <form class="mt-2 flex gap-2" @submit.prevent="addPin">
              <input v-model="newPin" class="input" maxlength="500" placeholder="Например: у героя есть факел" aria-label="Новый пин" />
              <button class="btn-primary shrink-0" type="submit">+</button>
            </form>
            <ul class="mt-2 space-y-1">
              <li v-for="pin in pins" :key="pin.id" class="flex items-start gap-2 rounded-lg border border-edge px-3 py-2 text-sm">
                <Sparkles v-if="pin.is_ai" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-accent" aria-label="Предложено ИИ" />
                <span class="flex-1">{{ pin.content }}</span>
                <button class="text-muted transition hover:text-rose-500" aria-label="Удалить пин" @click="emit('deletePin', pin.id)"><X class="h-3.5 w-3.5" /></button>
              </li>
              <li v-if="!pins.length" class="text-xs text-muted">Пока пусто. Добавьте факт или дождитесь предложений от ИИ.</li>
            </ul>
          </section>

          <section>
            <div class="flex items-center justify-between">
              <h3 class="text-xs uppercase tracking-wide text-muted">Хроника (summary)</h3>
              <button class="text-xs text-accent" @click="editingSummary = !editingSummary">
                {{ editingSummary ? 'Отмена' : 'Редактировать' }}
              </button>
            </div>
            <template v-if="editingSummary">
              <textarea v-model="summaryDraft" class="input mt-2 min-h-32" aria-label="Хроника чата" />
              <button class="btn-primary mt-2" @click="saveSummary">Сохранить</button>
            </template>
            <p v-else class="mt-1 whitespace-pre-wrap text-sm text-muted">
              {{ summary || 'Хроника появится после 20 сообщений — старые сцены сжимаются автоматически.' }}
            </p>
          </section>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
