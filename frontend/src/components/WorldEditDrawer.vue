<script setup lang="ts">
import { ref, watch } from 'vue';
import { Trash2 } from 'lucide-vue-next';
import DrawerPanel from '@/components/DrawerPanel.vue';
import TagInput from '@/components/TagInput.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import { GENRE_OPTIONS, TAG_SUGGESTIONS, TONE_OPTIONS, VISIBILITY_OPTIONS } from '@/lib/worldOptions';
import type { World, WorldGenre } from '@/api/types';

const props = defineProps<{
  open: boolean;
  world: World | null;
}>();

const emit = defineEmits<{
  close: [];
  delete: [];
}>();

const store = useWorldsStore();
const ui = useUiStore();

const draft = ref({
  title: '',
  tagline: '',
  genre: 'fantasy' as WorldGenre,
  tags: [] as string[],
  tone: 'epic',
  description: '',
  rules: '',
  visibility: 'private' as World['visibility'],
  nsfw: false,
  cover_image_url: '',
});
const error = ref('');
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
      tags: [...(world.tags ?? [])],
      tone: world.tone ?? 'epic',
      description: world.description,
      rules: world.rules ?? '',
      visibility: world.visibility,
      nsfw: world.nsfw,
      cover_image_url: world.cover_image_url ?? '',
    };
    error.value = '';
  },
  { immediate: true },
);

async function save(): Promise<void> {
  if (!props.world) return;
  const title = draft.value.title.trim();
  const description = draft.value.description.trim();

  if (title.length < 3) {
    error.value = 'Название — минимум 3 символа.';
    return;
  }
  if (description.length < 10) {
    error.value = 'Описание мира — минимум 10 символов.';
    return;
  }
  if (description.length > 5000) {
    error.value = 'Описание мира — не более 5000 символов.';
    return;
  }

  saving.value = true;
  try {
    await store.update(props.world.id, {
      title,
      tagline: draft.value.tagline.trim() || null,
      genre: draft.value.genre,
      tags: draft.value.tags,
      tone: draft.value.tone,
      description,
      rules: draft.value.rules.trim() || null,
      visibility: draft.value.visibility,
      nsfw: draft.value.nsfw,
      cover_image_url: draft.value.cover_image_url.trim() || null,
    } as Partial<World>);
    error.value = '';
    ui.toast('Мир обновлён', 'success');
    emit('close');
  } catch (err) {
    error.value = apiErrorMessage(err);
    ui.toast(apiErrorMessage(err), 'error');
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
          <option v-for="genre in GENRE_OPTIONS" :key="genre.value" :value="genre.value">{{ genre.label }}</option>
        </select>
      </label>
      <label class="block text-sm">Тон
        <select v-model="draft.tone" class="input mt-1">
          <option v-for="tone in TONE_OPTIONS" :key="tone.value" :value="tone.value">{{ tone.label }}</option>
        </select>
      </label>
      <div class="block text-sm">
        <span>Теги</span>
        <TagInput v-model="draft.tags" class="mt-1" :suggestions="TAG_SUGGESTIONS" />
      </div>
      <label class="block text-sm">Описание <textarea v-model="draft.description" class="input mt-1 min-h-24" /></label>
      <label class="block text-sm">Правила <textarea v-model="draft.rules" class="input mt-1 min-h-16" /></label>
      <label class="block text-sm">Доступ
        <select v-model="draft.visibility" class="input mt-1">
          <option v-for="option in VISIBILITY_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
      </label>
      <label class="block text-sm">Обложка (ссылка) <input v-model="draft.cover_image_url" class="input mt-1" maxlength="500" /></label>
      <label class="flex items-center gap-2 text-sm"><input v-model="draft.nsfw" type="checkbox" /> 18+</label>

      <p v-if="error" class="text-xs text-rose-400">{{ error }}</p>

      <button class="btn-primary w-full" :disabled="saving" @click="save">
        {{ saving ? 'Сохраняем…' : 'Сохранить' }}
      </button>
      <button class="btn-ghost w-full border-rose-500/40 text-rose-400" :disabled="saving" @click="emit('delete')">
        <Trash2 class="h-4 w-4" /> Удалить мир
      </button>
    </div>
  </DrawerPanel>
</template>
