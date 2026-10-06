<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import { computed, ref, watch } from 'vue';
import DrawerPanel from '@/components/DrawerPanel.vue';
import InfoHint from '@/components/InfoHint.vue';
import { useAuthStore } from '@/stores/auth';
import { useChatStore } from '@/stores/chat';
import type { Chat, ChatStyle } from '@/api/types';

const props = defineProps<{
  open: boolean;
  chat: Chat | null;
}>();

const emit = defineEmits<{
  close: [];
}>();

const auth = useAuthStore();
const store = useChatStore();

const title = ref('');
const provider = ref<string>('');
const model = ref<string>('');
const recentLimit = ref(15);
const summaryEnabled = ref(true);
const loreEnabled = ref(true);
const pinsEnabled = ref(true);
const style = ref<ChatStyle>('balanced');
const saving = ref(false);

const styleOptions: Array<{ value: ChatStyle; label: string }> = [
  { value: 'balanced', label: 'Живой (сбалансированный)' },
  { value: 'cinematic', label: 'Кинематографичный' },
  { value: 'playful', label: 'Игривый' },
  { value: 'minimal', label: 'Минималистичный' },
];

const providerOptions = computed(() => [
  { value: '', label: 'По умолчанию' },
  ...store.providers.map((item) => ({ value: item.slug, label: `${item.name}${item.is_default ? ' (базовый)' : ''}` })),
]);

/** Модели выбранного провайдера (или все включённые), cheap-first — как в пресете реестра. */
const modelOptions = computed(() => {
  const providers = provider.value === ''
    ? store.providers
    : store.providers.filter((item) => item.slug === provider.value);
  return providers.flatMap((item) => item.models.map((slug) => ({ value: slug, label: `${item.name} · ${slug}` })));
});

watch(
  () => [props.open, props.chat?.id],
  () => {
    if (!props.open || !props.chat) return;
    title.value = props.chat.title;
    provider.value = props.chat.provider ?? '';
    model.value = props.chat.prompt_snapshot?.params?.model ?? '';
    const context = props.chat.settings?.context ?? {};
    recentLimit.value = Number(context.recent_limit ?? 15);
    summaryEnabled.value = context.summary_enabled !== false;
    loreEnabled.value = context.lore_enabled !== false;
    pinsEnabled.value = context.pins_enabled !== false;
    style.value = context.style ?? 'balanced';
    void store.loadProviders();
  },
  { immediate: true },
);

async function save(): Promise<void> {
  if (!props.chat) return;
  saving.value = true;
  try {
    await store.updateChatSettings({
      title: title.value.trim(),
      provider: provider.value === '' ? null : provider.value,
      model: model.value === '' ? null : model.value,
      context: {
        recent_limit: recentLimit.value,
        summary_enabled: summaryEnabled.value,
        lore_enabled: loreEnabled.value,
        pins_enabled: pinsEnabled.value,
        style: style.value,
      },
    });
    emit('close');
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <DrawerPanel :open="open" title="Настройки чата" @close="emit('close')">
    <div v-if="chat" class="space-y-4">
      <label class="block text-sm">
        <span class="flex items-center gap-1.5">Название <InfoHint text="Заголовок чата в сайдбаре." /></span>
        <input v-model="title" class="input mt-1" maxlength="150" />
      </label>

      <label class="block text-sm">
        <span class="flex items-center gap-1.5">Провайдер <InfoHint text="Какая LLM генерирует ответы в этом чате. На Free доступен только базовый." /></span>
        <UiSelect v-model="provider" class="mt-1" :options="providerOptions" aria-label="Провайдер" :disabled="!auth.isPro" />
        <span v-if="!auth.isPro" class="mt-1 block text-xs text-muted">
          Смена провайдера доступна на Pro — на Free используется базовый.
        </span>
      </label>

      <label class="block text-sm">
        <span class="flex items-center gap-1.5">Модель <InfoHint text="Какая модель отвечает в этом чате. Дешёвые NSFW/RP-модели — сверху списка." /></span>
        <UiSelect v-model="model" class="mt-1" :options="modelOptions.length ? [{ value: '', label: 'По умолчанию' }, ...modelOptions] : [{ value: '', label: 'Нет доступных моделей' }]" aria-label="Модель" />
        <span v-if="!auth.isPro" class="mt-1 block text-xs text-muted">
          На Free доступна базовая модель; на Pro — все включённые провайдеры.
        </span>
      </label>

      <label class="block text-sm">
        <span class="flex items-center gap-1.5">Стиль ответов <InfoHint text="Насколько живо и «по-человечески» отвечает персона. Влияет на тон, длину и атмосферу." /></span>
        <UiSelect v-model="style" class="mt-1" :options="styleOptions" aria-label="Стиль ответов" />
      </label>

      <label class="block text-sm">
        <span class="flex items-center gap-1.5">Окно контекста: {{ recentLimit }} сообщений <InfoHint text="Сколько последних сообщений уходит в промпт — остальное заменяет саммари." /></span>
        <input v-model.number="recentLimit" type="range" min="4" max="40" step="1" class="mt-1 w-full" />
      </label>

      <div class="space-y-2 text-sm">
        <label class="flex items-center gap-2"><input v-model="summaryEnabled" type="checkbox" /> Хроника (саммари)</label>
        <label class="flex items-center gap-2"><input v-model="loreEnabled" type="checkbox" /> Факты мира (лор)</label>
        <label class="flex items-center gap-2"><input v-model="pinsEnabled" type="checkbox" /> Пины-факты</label>
        <InfoHint text="Отключите слой, чтобы не подмешивать его в контекст — экономит токены." class="ml-1" />
      </div>

      <button class="btn-primary w-full" :disabled="saving" @click="save">
        {{ saving ? 'Сохраняем…' : 'Сохранить' }}
      </button>
    </div>
  </DrawerPanel>
</template>
