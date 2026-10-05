<script setup lang="ts">
import { ref, watch } from 'vue';
import DrawerPanel from '@/components/DrawerPanel.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import type { World, WorldGenre } from '@/api/types';

const props = defineProps<{
  open: boolean;
  world: World | null;
}>();

const emit = defineEmits<{
  close: [];
}>();

const store = useWorldsStore();
const ui = useUiStore();

const draft = ref({
  title: '',
  tagline: '',
  genre: 'fantasy' as WorldGenre,
  tags: '',
  tone: 'epic',
  description: '',
  rules: '',
  visibility: 'private' as World['visibility'],
  nsfw: false,
  cover_image_url: '',
});
const saving = ref(false);

watch(
  () => [props.open, props.world?.id],
  () => {
    if (!props.open || !props.world) return;
    const world = props.world;
    draft.value = {
      title: world.title,
      tagline: world.tagline ?? '',
      genre: world.genre,
      tags: (world.tags ?? []).join(', '),
      tone: world.tone ?? 'epic',
      description: world.description,
      rules: world.rules ?? '',
      visibility: world.visibility,
      nsfw: world.nsfw,
      cover_image_url: world.cover_image_url ?? '',
    };
  },
  { immediate: true },
);

async function save(): Promise<void> {
  if (!props.world) return;
  saving.value = true;
  try {
    await store.update(props.world.id, {
      title: draft.value.title.trim(),
      tagline: draft.value.tagline.trim() || null,
      genre: draft.value.genre,
      tags: draft.value.tags.split(',').map((tag) => tag.trim()).filter(Boolean),
      tone: draft.value.tone.trim() || 'epic',
      description: draft.value.description,
      rules: draft.value.rules.trim() || null,
      visibility: draft.value.visibility,
      nsfw: draft.value.nsfw,
      cover_image_url: draft.value.cover_image_url.trim() || null,
    } as Partial<World>);
    ui.toast('Мир обновлён', 'success');
    emit('close');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <DrawerPanel :open="open" title="Редактировать мир" @close="emit('close')">
    <div v-if="world" class="space-y-3">
      <label class="block text-sm">Название <input v-model="draft.title" class="input mt-1" maxlength="150" /></label>
      <label class="block text-sm">Слоган <input v-model="draft.tagline" class="input mt-1" maxlength="120" /></label>
      <label class="block text-sm">Жанр
        <select v-model="draft.genre" class="input mt-1">
          <option value="fantasy">Фэнтези</option>
          <option value="scifi">Sci-Fi</option>
          <option value="cyberpunk">Киберпанк</option>
          <option value="horror">Хоррор</option>
          <option value="romance">Романтика</option>
          <option value="history">История</option>
          <option value="custom">Свой</option>
        </select>
      </label>
      <label class="block text-sm">Теги (через запятую) <input v-model="draft.tags" class="input mt-1" /></label>
      <label class="block text-sm">Тон <input v-model="draft.tone" class="input mt-1" maxlength="30" /></label>
      <label class="block text-sm">Описание <textarea v-model="draft.description" class="input mt-1 min-h-24" /></label>
      <label class="block text-sm">Правила <textarea v-model="draft.rules" class="input mt-1 min-h-16" /></label>
      <label class="block text-sm">Доступ
        <select v-model="draft.visibility" class="input mt-1">
          <option value="private">Приватный</option>
          <option value="public">Публичный</option>
          <option value="unlisted">По ссылке</option>
        </select>
      </label>
      <label class="block text-sm">Обложка (ссылка) <input v-model="draft.cover_image_url" class="input mt-1" maxlength="500" /></label>
      <label class="flex items-center gap-2 text-sm"><input v-model="draft.nsfw" type="checkbox" /> 18+</label>

      <button class="btn-primary w-full" :disabled="saving" @click="save">
        {{ saving ? 'Сохраняем…' : 'Сохранить' }}
      </button>
    </div>
  </DrawerPanel>
</template>
