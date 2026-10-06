<script setup lang="ts">
import { ChevronLeft, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import ErrorState from '@/components/ErrorState.vue';
import InfoHint from '@/components/InfoHint.vue';
import LoadingSkeleton from '@/components/LoadingSkeleton.vue';
import MediaUploader from '@/components/MediaUploader.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import TagInput from '@/components/TagInput.vue';
import UiSelect from '@/components/UiSelect.vue';
import { apiErrorMessage } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useWorldsStore } from '@/stores/worlds';
import { GENRE_OPTIONS, TAG_SUGGESTIONS, TONE_OPTIONS, VISIBILITY_OPTIONS } from '@/lib/worldOptions';
import type { World, WorldGenre } from '@/api/types';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();
const worlds = useWorldsStore();

const worldId = computed(() => Number(route.params.id));
const loading = ref(true);
const loadError = ref('');
const forbidden = ref(false);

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
const deleteOpen = ref(false);
const deleting = ref(false);

const descriptionLength = computed(() => draft.value.description.trim().length);

function fill(world: World): void {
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
}

async function load(): Promise<void> {
  loading.value = true;
  loadError.value = '';
  forbidden.value = false;
  try {
    const world = await worlds.open(worldId.value);
    if (world.owner_id !== auth.user?.id) {
      forbidden.value = true;
      return;
    }
    fill(world);
  } catch (err) {
    loadError.value = apiErrorMessage(err);
  } finally {
    loading.value = false;
  }
}

onMounted(() => void load());

async function save(): Promise<void> {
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
    await worlds.update(worldId.value, {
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
    await router.push({ name: 'world-detail', params: { id: worldId.value } });
  } catch (err) {
    error.value = apiErrorMessage(err);
  } finally {
    saving.value = false;
  }
}

async function confirmDelete(): Promise<void> {
  deleting.value = true;
  try {
    await worlds.remove(worldId.value, true);
    ui.toast('Мир удалён', 'success');
    await router.push({ name: 'worlds' });
  } catch (err) {
    ui.toast(apiErrorMessage(err), 'error');
  } finally {
    deleting.value = false;
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <button class="flex items-center gap-1 text-sm text-muted hover:text-ink" @click="router.back()">
        <ChevronLeft class="h-4 w-4" /> Назад
      </button>
      <h1 class="truncate text-sm font-semibold">Редактировать мир</h1>
    </template>

    <div class="h-full overflow-y-auto p-4">
      <div class="mx-auto max-w-3xl">
        <LoadingSkeleton v-if="loading" :rows="8" />

        <ErrorState
          v-else-if="loadError"
          title="Мир не загрузился"
          :description="loadError"
          @retry="load"
        />

        <ErrorState
          v-else-if="forbidden"
          title="Чужой мир"
          description="Редактировать можно только свой мир."
        />

        <div v-else class="card space-y-4 p-4">
          <label class="block text-sm">Название
            <input v-model="draft.title" class="input mt-1" maxlength="150" />
          </label>
          <label class="block text-sm">Слоган
            <InfoHint text="Одна цепляющая фраза, до 120 символов." class="ml-1" />
            <input v-model="draft.tagline" class="input mt-1" maxlength="120" />
          </label>
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm">Жанр
              <UiSelect v-model="draft.genre" class="mt-1" :options="GENRE_OPTIONS" aria-label="Жанр" />
            </label>
            <label class="block text-sm">Тон
              <UiSelect v-model="draft.tone" class="mt-1" :options="TONE_OPTIONS" aria-label="Тон" />
            </label>
          </div>
          <div class="block text-sm">
            <span class="flex items-center gap-1.5">Теги <InfoHint text="До 10, строчная латиница и дефис." /></span>
            <TagInput v-model="draft.tags" class="mt-1" :suggestions="TAG_SUGGESTIONS" />
          </div>
          <label class="block text-sm">
            <span class="flex items-center gap-1.5">Описание <InfoHint text="Атмосфера и завязка мира." /></span>
            <textarea v-model="draft.description" class="input mt-1 min-h-32" />
            <span class="mt-1 block text-right text-xs text-muted">{{ descriptionLength }} / 5000</span>
          </label>
          <label class="block text-sm">Правила
            <textarea v-model="draft.rules" class="input mt-1 min-h-20" />
          </label>
          <label class="block text-sm">Доступ
            <UiSelect v-model="draft.visibility" class="mt-1" :options="VISIBILITY_OPTIONS" aria-label="Доступ" />
          </label>
          <div class="block text-sm">
            <span>Обложка</span>
            <MediaUploader v-model="draft.cover_image_url" :upload-url="`/worlds/${worldId}/cover`" label="Загрузить обложку" class="mt-1" />
          </div>
          <label class="flex items-center gap-2 text-sm"><input v-model="draft.nsfw" type="checkbox" /> 18+</label>

          <p v-if="error" class="text-xs text-rose-400">{{ error }}</p>

          <div class="flex flex-col gap-2">
            <button class="btn-primary w-full" :disabled="saving" @click="save">
              {{ saving ? 'Сохраняем…' : 'Сохранить' }}
            </button>
            <button class="btn-ghost w-full border-rose-500/40 text-rose-400" @click="deleteOpen = true">
              <Trash2 class="h-4 w-4" /> Удалить мир
            </button>
          </div>
        </div>
      </div>
    </div>

    <ModalDialog :open="deleteOpen" title="Удалить мир?" @close="deleteOpen = false">
      <p class="text-sm text-muted">Мир будет удалён вместе с персонажами, локациями, лором и чатами.</p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteOpen = false">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Удаляем…' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>
  </AppShell>
</template>
