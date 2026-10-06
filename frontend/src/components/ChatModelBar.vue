<script setup lang="ts">
import { Cpu } from 'lucide-vue-next';
import { computed } from 'vue';
import UiSelect from '@/components/UiSelect.vue';
import { useChatStore } from '@/stores/chat';
import { useUiStore } from '@/stores/ui';
import type { Chat } from '@/api/types';

const props = defineProps<{ chat: Chat | null }>();

const chatStore = useChatStore();
const ui = useUiStore();

const firstModel = computed(() => chatStore.providers.flatMap((provider) => provider.models)[0] ?? '');

const currentModel = computed(
  () => props.chat?.prompt_snapshot?.params?.model ?? ui.defaultModel ?? firstModel.value,
);

const options = computed(() => {
  const list: Array<{ value: string; label: string }> = [];
  for (const provider of chatStore.providers) {
    for (const model of provider.models) {
      list.push({ value: model, label: model });
    }
  }
  const current = currentModel.value;
  if (current && !list.some((item) => item.value === current)) {
    list.unshift({ value: current, label: `${current} (текущая)` });
  }
  return list;
});

async function onSelect(value: string): Promise<void> {
  if (!props.chat) {
    ui.setDefaultModel(value);
    return;
  }
  await chatStore.updateChatSettings({ model: value });
}
</script>

<template>
  <div class="flex items-center gap-2 border-t border-edge/60 px-4 py-1.5 text-xs text-muted">
    <Cpu class="h-3.5 w-3.5 shrink-0" />
    <label class="flex flex-1 items-center gap-1.5">
      <span class="whitespace-nowrap">Модель</span>
      <UiSelect
        :model-value="currentModel"
        :options="options.length ? options : [{ value: currentModel, label: currentModel || 'нет доступных' }]"
        aria-label="Модель ИИ"
        @update:model-value="onSelect"
      />
    </label>
    <span v-if="chat" class="ml-auto hidden truncate sm:inline">Применяется к этому чату</span>
  </div>
</template>
