<script setup lang="ts">
import { ImagePlus, Loader2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { api, apiErrorMessage } from '@/api/client';
import { useUiStore } from '@/stores/ui';

const props = withDefaults(
  defineProps<{
    modelValue: string | null;
    uploadUrl: string;
    label?: string;
    round?: boolean;
    kind?: string;
  }>(),
  { label: 'Загрузить фото', round: false, kind: '' },
);

const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>();

const ui = useUiStore();
const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref(false);
const preview = ref<string | null>(null);
const error = ref('');

const shown = computed(() => preview.value ?? props.modelValue ?? null);

function pick(): void {
  error.value = '';
  fileInput.value?.click();
}

async function onFile(event: Event): Promise<void> {
  const file = (event.target as HTMLInputElement).files?.[0];
  if (!file) return;
  error.value = '';
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
    error.value = 'Только jpg, png или webp.';
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    error.value = 'Файл больше 5 МБ.';
    return;
  }
  preview.value = URL.createObjectURL(file);
  uploading.value = true;
  try {
    const form = new FormData();
    form.append('file', file);
    if (props.kind) form.append('kind', props.kind);
    // Content-Type НЕ ставим вручную: браузер сам добавит boundary,
    // иначе Laravel не увидит файл и вернёт 422.
    const { data } = await api.post<{ data: { url: string } }>(props.uploadUrl, form);
    emit('update:modelValue', data.data.url);
    ui.toast('Фото загружено', 'success');
  } catch (err) {
    error.value = apiErrorMessage(err);
  } finally {
    uploading.value = false;
    preview.value = null;
    if (fileInput.value) fileInput.value.value = '';
  }
}

function clear(): void {
  emit('update:modelValue', null);
}
</script>

<template>
  <div class="flex items-center gap-3">
    <div
      class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden bg-gradient-to-br from-accent to-accent-2 text-xl font-semibold text-accent-ink"
      :class="round ? 'rounded-full' : 'rounded-2xl'"
    >
      <img v-if="shown" :src="shown" alt="Фото" class="h-full w-full object-cover" />
      <ImagePlus v-else class="h-6 w-6 opacity-70" />
    </div>
    <div class="min-w-0 flex-1">
      <div class="flex flex-wrap gap-2">
        <button type="button" class="btn-ghost text-xs" :disabled="uploading" @click="pick">
          <Loader2 v-if="uploading" class="h-3.5 w-3.5 animate-spin" />
          <ImagePlus v-else class="h-3.5 w-3.5" />
          {{ uploading ? 'Загружаем…' : label }}
        </button>
        <button v-if="shown" type="button" class="btn-ghost text-xs" :disabled="uploading" @click="clear">
          <X class="h-3.5 w-3.5" /> Убрать
        </button>
      </div>
      <p v-if="error" class="mt-1 text-xs text-rose-400">{{ error }}</p>
      <p v-else class="mt-1 text-xs text-muted">jpg/png/webp до 5 МБ</p>
      <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFile" />
    </div>
  </div>
</template>
