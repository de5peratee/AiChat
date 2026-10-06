<script setup lang="ts">
import { Mic, MicOff, Paperclip, Send, Square } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import { useVoiceInput } from '@/composables/useVoiceInput';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';

defineProps<{ streaming: boolean; stopping: boolean; queuedCount: number }>();
const emit = defineEmits<{ send: [content: string]; stop: [] }>();

const ui = useUiStore();
const auth = useAuthStore();
const draft = ref('');
const textarea = ref<HTMLTextAreaElement | null>(null);
const MAX = 8000;
const voiceBase = ref('');

const voiceAllowed = computed(() => auth.can('voice'));

const voice = useVoiceInput(
  (transcript, final) => {
    draft.value = (voiceBase.value + transcript).slice(0, MAX);
    if (final) voiceBase.value = draft.value;
    void autosize();
  },
  () => ({ lang: ui.voice.lang, deviceId: ui.voice.deviceId, autoStop: ui.voice.autoStop }),
);

function toggleVoice(): void {
  if (!voiceAllowed.value) {
    ui.toast('Голосовой ввод доступен на тарифе Pro.', 'info');
    return;
  }
  if (!voice.supported.value) {
    ui.toast('Голосовой ввод доступен в Chrome и Edge.', 'info');
    return;
  }
  if (!voice.listening.value) {
    voiceBase.value = draft.value;
  } else if (voice.error.value) {
    ui.toast(voice.error.value, 'error');
  }
  voice.toggle();
}

const remaining = computed(() => MAX - draft.value.length);
const canSend = computed(() => draft.value.trim() !== '' && draft.value.length <= MAX);

async function autosize(): Promise<void> {
  await nextTick();
  const el = textarea.value;
  if (!el) return;
  el.style.height = 'auto';
  el.style.height = `${Math.min(el.scrollHeight, 220)}px`;
}

function submit(): void {
  const content = draft.value.trim();
  if (content === '' || content.length > MAX) return;
  emit('send', content);
  draft.value = '';
  voiceBase.value = '';
  void autosize();
}
</script>

<template>
  <div class="border-t border-edge bg-canvas/80 p-3">
    <p v-if="queuedCount > 0" class="pb-1.5 text-xs text-amber-400">
      В очереди: {{ queuedCount }} — отправится следом за текущим ответом.
    </p>
    <div class="composer">
      <button class="composer-icon" disabled title="Прикрепить файл — v2" aria-label="Прикрепить файл">
        <Paperclip class="h-4 w-4" />
      </button>

      <textarea
        ref="textarea"
        v-model="draft"
        rows="1"
        class="composer-area"
        placeholder="Опишите действие или реплику… (Enter — отправить, Shift+Enter — новая строка)"
        aria-label="Сообщение"
        @input="autosize"
        @keydown.enter.exact.prevent="submit"
      />

      <div class="flex items-center gap-1.5">
        <button
          class="composer-icon voice-btn"
          :class="{ 'voice-btn--on': voice.listening.value }"
          :style="{ '--level': voice.level.value }"
          :disabled="!voice.supported.value || !voiceAllowed"
          :aria-pressed="voice.listening.value"
          :aria-label="voice.listening.value ? 'Остановить диктовку' : 'Голосовой ввод'"
          :title="!voiceAllowed ? 'Голосовой ввод — на тарифе Pro' : (voice.supported.value ? (voice.listening.value ? 'Остановить диктовку' : 'Голосовой ввод') : 'Голосовой ввод не поддерживается')"
          @click="toggleVoice"
        >
          <template v-if="voice.listening.value">
            <span class="voice-halo" aria-hidden="true" />
            <span class="voice-bars" aria-hidden="true">
              <span class="voice-bar" />
              <span class="voice-bar" />
              <span class="voice-bar" />
              <span class="voice-bar" />
            </span>
          </template>
          <Mic v-else-if="voice.supported.value" class="h-4 w-4" />
          <MicOff v-else class="h-4 w-4" />
        </button>

        <button
          v-if="streaming"
          class="btn-ghost border-rose-500/40 px-2.5 py-1.5 text-rose-500"
          :disabled="stopping"
          @click="emit('stop')"
        >
          <Square class="h-3.5 w-3.5 fill-current" /> {{ stopping ? 'Останавливаю…' : 'Stop' }}
        </button>
        <button v-else class="btn-primary px-3 py-1.5" :disabled="!canSend" @click="submit">
          <Send class="h-4 w-4" /> Отправить
        </button>
      </div>
    </div>
    <div class="flex items-center justify-between px-1 pt-1 text-[11px] text-muted">
      <span v-if="voice.listening.value" class="inline-flex items-center gap-1.5 text-accent">
        <span class="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-current" />
        Слушаю… текст появляется по мере речи
      </span>
      <span v-else-if="stopping" class="text-rose-400">Останавливаю генерацию…</span>
      <span v-else />
      <span :class="{ 'text-rose-400': remaining < 500 }">{{ remaining }}</span>
    </div>
  </div>
</template>
