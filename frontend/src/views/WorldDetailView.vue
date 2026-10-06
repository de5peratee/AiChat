<script setup lang="ts">
import { Drama, GitBranch, Link2, Map, MessagesSquare, Pencil, ScrollText, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import TagInput from '@/components/TagInput.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useChatStore } from '@/stores/chat';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { api, apiErrorMessage } from '@/api/client';
import { GENRE_OPTIONS, TAG_SUGGESTIONS, TONE_OPTIONS, VISIBILITY_OPTIONS } from '@/lib/worldOptions';
import type { Chat, Paginated, WorldGenre } from '@/api/types';

const route = useRoute();
const router = useRouter();
const worlds = useWorldsStore();
const chats = useChatStore();
const auth = useAuthStore();
const ui = useUiStore();

const worldId = computed(() => Number(route.params.id));
const tab = ref<'locations' | 'lore' | 'personas' | 'prompts' | 'chats'>('locations');
const shareOpen = ref(false);
const shareUrl = ref('');
const editOpen = ref(false);
const personaForChat = ref<number | null>(null);

const editDraft = reactive<{
  title: string; tagline: string; description: string; rules: string;
  genre: WorldGenre; tags: string[];
  visibility: 'private' | 'public' | 'unlisted'; tone: string;
}>({ title: '', tagline: '', description: '', rules: '', genre: 'fantasy', tags: [], visibility: 'private', tone: 'epic' });
const editError = ref('');

const isOwner = computed(() => worlds.current?.owner_id === auth.user?.id);
// Чаты этого мира грузим локально, чтобы не затирать общий список в сайдбаре.
const worldChats = ref<Chat[]>([]);

async function loadWorldChats(): Promise<void> {
  try {
    const { data } = await api.get<Paginated<Chat>>('/chats', { params: { world_id: worldId.value, per_page: 30 } });
    worldChats.value = data.data;
  } catch {
    worldChats.value = [];
  }
}

onMounted(async () => {
  try {
    await worlds.open(worldId.value);
    await Promise.all([
      worlds.loadPersonas(worldId.value),
      worlds.loadLocations(worldId.value),
      worlds.loadLore(worldId.value),
      worlds.loadTemplates(),
      loadWorldChats(),
    ]);
  } catch {
    ui.toast('Не удалось загрузить мир', 'error');
    return;
  }
  if (worlds.current) {
    Object.assign(editDraft, {
      title: worlds.current.title,
      tagline: worlds.current.tagline ?? '',
      description: worlds.current.description,
      rules: worlds.current.rules ?? '',
      genre: worlds.current.genre,
      tags: [...(worlds.current.tags ?? [])],
      visibility: worlds.current.visibility,
      tone: worlds.current.tone,
    });
    personaForChat.value = worlds.personas[0]?.id ?? null;
  }
});

async function saveEdit(): Promise<void> {
  const title = editDraft.title.trim();
  const description = editDraft.description.trim();
  if (title.length < 3) {
    editError.value = 'Название — минимум 3 символа.';
    return;
  }
  if (description.length < 10) {
    editError.value = 'Описание мира — минимум 10 символов.';
    return;
  }
  if (description.length > 5000) {
    editError.value = 'Описание мира — не более 5000 символов.';
    return;
  }

  try {
    await worlds.update(worldId.value, {
      title,
      tagline: editDraft.tagline.trim() || null,
      description,
      rules: editDraft.rules.trim() || null,
      genre: editDraft.genre,
      tags: editDraft.tags,
      visibility: editDraft.visibility,
      tone: editDraft.tone,
    });
    editError.value = '';
    editOpen.value = false;
    ui.toast('Мир обновлён', 'success');
  } catch (error) {
    editError.value = apiErrorMessage(error);
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function fork(): Promise<void> {
  try {
    const copy = await worlds.fork(worldId.value);
    ui.toast('Копия создана — она приватная.', 'success');
    await router.push({ name: 'world-detail', params: { id: copy.id } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function openShare(): Promise<void> {
  try {
    const share = await worlds.share(worldId.value, 'fork');
    shareUrl.value = `${window.location.origin}/s/${share.token}`;
    shareOpen.value = true;
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function copyShare(): Promise<void> {
  await navigator.clipboard.writeText(shareUrl.value);
  ui.toast('Ссылка скопирована', 'success');
}

async function startChat(): Promise<void> {
  try {
    const created = await chats.createChat({ world_id: worldId.value, persona_id: personaForChat.value });
    await router.push({ name: 'chat', params: { id: created.id } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

const deleteOpen = ref(false);
const deleting = ref(false);
const deleteChatsCount = ref(0);

function remove(): void {
  deleteChatsCount.value = worldChats.value.length || (worlds.current?.chats_count ?? 0);
  deleteOpen.value = true;
}

async function confirmRemove(): Promise<void> {
  deleting.value = true;
  try {
    await worlds.remove(worldId.value, true);
    ui.toast('Мир удалён', 'success');
    deleteOpen.value = false;
    await router.push('/worlds');
  } catch (error) {
    const payload = (error as { response?: { data?: { chats_count?: number } } }).response?.data;
    if (payload?.chats_count) deleteChatsCount.value = payload.chats_count;
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    deleting.value = false;
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <h1 class="truncate text-sm font-semibold">{{ worlds.current?.title ?? 'Мир' }}</h1>
    </template>

    <div class="h-full overflow-y-auto">
      <header class="border-b border-edge">
        <div class="relative h-44 bg-gradient-to-br from-accent/30 via-accent-2/20 to-surface">
          <img v-if="worlds.current?.cover_image_url" :src="worlds.current.cover_image_url" alt="" class="h-full w-full object-cover" />
        </div>
        <div class="p-4">
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-semibold">{{ worlds.current?.title }}</h1>
            <span class="chip">{{ worlds.current?.genre }}</span>
            <span class="chip">тон: {{ worlds.current?.tone }}</span>
            <span v-if="worlds.current?.nsfw" class="rounded-full bg-rose-600/90 px-2 py-0.5 text-xs text-white">18+</span>
          </div>
          <p v-if="worlds.current?.tagline" class="mt-1 text-muted">{{ worlds.current.tagline }}</p>
          <div class="mt-2 flex flex-wrap gap-1">
            <span v-for="tag in worlds.current?.tags ?? []" :key="tag" class="chip">{{ tag }}</span>
          </div>
          <div class="mt-4 flex flex-wrap items-center gap-2">
            <select v-if="worlds.personas.length" v-model.number="personaForChat" class="input max-w-48" aria-label="Персона для чата">
              <option v-for="persona in worlds.personas" :key="persona.id" :value="persona.id">{{ persona.name }}</option>
            </select>
            <button class="btn-primary" @click="startChat">Начать чат</button>
            <template v-if="isOwner">
              <button class="btn-ghost" @click="editOpen = true"><Pencil class="h-4 w-4" /> Редактировать</button>
              <button class="btn-ghost" @click="openShare"><Link2 class="h-4 w-4" /> Share</button>
              <button class="btn-ghost border-rose-500/40 text-rose-500" @click="remove"><Trash2 class="h-4 w-4" /> Удалить</button>
            </template>
            <button class="btn-ghost" @click="fork"><GitBranch class="h-4 w-4" /> Форк</button>
          </div>
        </div>
      </header>

      <div class="flex gap-1 border-b border-edge px-4 pt-2" role="tablist">
        <button
          v-for="t in [
            { key: 'locations', label: 'Локации' },
            { key: 'lore', label: 'Лор-записи' },
            { key: 'personas', label: 'Персоны' },
            { key: 'prompts', label: 'Промты' },
            { key: 'chats', label: 'Чаты' },
          ] as const"
          :key="t.key"
          role="tab"
          :aria-selected="tab === t.key"
          class="rounded-t-lg px-3 py-2 text-sm"
          :class="tab === t.key ? 'bg-surface text-ink' : 'text-muted hover:text-ink'"
          @click="tab = t.key"
        >
          {{ t.label }}
        </button>
      </div>

      <div class="p-4">
        <template v-if="tab === 'locations'">
          <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="location in worlds.locations" :key="location.id" class="card p-3">
              <h3 class="text-sm font-medium">{{ location.name }} <span v-if="location.is_start" class="chip">старт</span></h3>
              <p class="mt-1 line-clamp-3 text-xs text-muted">{{ location.description }}</p>
            </div>
          </div>
          <EmptyState v-if="!worlds.locations.length" title="Локаций пока нет" description="Добавьте локации — мир будет двигать карту по ходу диалога." :icon="Map" />
        </template>

        <template v-else-if="tab === 'lore'">
          <div class="space-y-2">
            <div v-for="entry in worlds.lore" :key="entry.id" class="card p-3">
              <h3 class="text-sm font-medium">
                {{ entry.title }}
                <span v-if="entry.always_on" class="chip ml-1">always</span>
                <span v-if="!entry.enabled" class="chip ml-1">выкл</span>
              </h3>
              <p class="mt-1 text-sm text-muted">{{ entry.content }}</p>
              <p class="mt-1 text-xs text-muted">ключи: {{ entry.keywords.join(', ') }}</p>
            </div>
          </div>
          <EmptyState v-if="!worlds.lore.length" title="Лор-записей нет" description="Ключевые слова подмешивают факты в контекст без лишних токенов." :icon="ScrollText" />
        </template>

        <template v-else-if="tab === 'personas'">
          <div class="grid gap-3 sm:grid-cols-2">
            <div v-for="persona in worlds.personas" :key="persona.id" class="card p-3">
              <h3 class="font-medium">{{ persona.name }}</h3>
              <p v-if="persona.tagline" class="text-sm text-muted">{{ persona.tagline }}</p>
              <p class="mt-1 line-clamp-3 text-sm">{{ persona.description }}</p>
              <div class="mt-2 flex flex-wrap gap-1">
                <span v-for="tag in persona.tags" :key="tag" class="chip">{{ tag }}</span>
              </div>
            </div>
          </div>
          <EmptyState v-if="!worlds.personas.length" title="Персон нет" description="Создайте NPC — с ним и будет говорить пользователь." :icon="Drama" />
        </template>

        <template v-else-if="tab === 'prompts'">
          <div class="space-y-2">
            <div v-for="template in worlds.templates" :key="template.id" class="card p-3">
              <h3 class="text-sm font-medium">
                {{ template.name }}
                <span v-if="template.is_system" class="chip ml-1">системный</span>
              </h3>
              <p class="mt-1 text-xs text-muted">temp {{ template.temperature }} · top_p {{ template.top_p }} · {{ template.model }} · {{ template.max_tokens }} токенов</p>
            </div>
          </div>
        </template>

        <template v-else>
          <div class="space-y-2">
            <RouterLink
              v-for="item in worldChats"
              :key="item.id"
              :to="{ name: 'chat', params: { id: item.id } }"
              class="card flex items-center justify-between p-3 hover:border-accent/60"
            >
              <span class="truncate text-sm">{{ item.title }}</span>
              <span class="text-xs text-muted">{{ item.persona_name }}</span>
            </RouterLink>
          </div>
          <EmptyState v-if="!worldChats.length" title="Чатов ещё нет" description="Начните первый диалог в этом мире." :icon="MessagesSquare" />
        </template>
      </div>
    </div>

    <ModalDialog :open="deleteOpen" title="Удалить мир?" @close="deleteOpen = false">
      <p v-if="deleteChatsCount > 0" class="text-sm text-rose-400">
        В мире {{ deleteChatsCount }} чатов — они будут удалены вместе с миром (soft delete).
      </p>
      <p v-else class="text-sm text-muted">
        Мир будет удалён вместе с персонажами, локациями и лором.
      </p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteOpen = false">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deleting" @click="confirmRemove">
          {{ deleting ? 'Удаляем…' : (deleteChatsCount > 0 ? 'Удалить вместе с чатами' : 'Удалить') }}
        </button>
      </div>
    </ModalDialog>

    <ModalDialog :open="editOpen" title="Редактировать мир" @close="editOpen = false">
      <div class="space-y-3">
        <label class="block text-sm">Название <input v-model="editDraft.title" class="input mt-1" maxlength="150" /></label>
        <label class="block text-sm">Слоган <input v-model="editDraft.tagline" class="input mt-1" maxlength="120" /></label>
        <div class="grid gap-3 sm:grid-cols-2">
          <label class="block text-sm">Жанр
            <select v-model="editDraft.genre" class="input mt-1">
              <option v-for="genre in GENRE_OPTIONS" :key="genre.value" :value="genre.value">{{ genre.label }}</option>
            </select>
          </label>
          <label class="block text-sm">Тон
            <select v-model="editDraft.tone" class="input mt-1">
              <option v-for="tone in TONE_OPTIONS" :key="tone.value" :value="tone.value">{{ tone.label }}</option>
            </select>
          </label>
        </div>
        <div class="block text-sm">
          <span>Теги</span>
          <TagInput v-model="editDraft.tags" class="mt-1" :suggestions="TAG_SUGGESTIONS" />
        </div>
        <label class="block text-sm">Описание <textarea v-model="editDraft.description" class="input mt-1 min-h-24" /></label>
        <label class="block text-sm">Правила <textarea v-model="editDraft.rules" class="input mt-1 min-h-16" /></label>
        <label class="block text-sm">Видимость
          <select v-model="editDraft.visibility" class="input mt-1">
            <option v-for="option in VISIBILITY_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </label>
        <p v-if="editError" class="text-xs text-rose-400">{{ editError }}</p>
        <button class="btn-primary w-full" @click="saveEdit">Сохранить</button>
      </div>
    </ModalDialog>

    <Teleport to="body">
      <div v-if="shareOpen" class="fixed inset-0 z-50 grid place-items-center bg-black/60 p-4" @mousedown.self="shareOpen = false">
        <div class="card w-full max-w-md p-5">
          <h2 class="font-semibold">Публичная ссылка</h2>
          <p class="mt-1 text-sm text-muted">Мир откроется read-only; получатели смогут форкнуть его себе.</p>
          <div class="mt-3 flex gap-2">
            <input :value="shareUrl" readonly class="input" aria-label="Ссылка на мир" />
            <button class="btn-primary shrink-0" @click="copyShare()">Копировать</button>
          </div>
          <button class="btn-ghost mt-3 w-full" @click="shareOpen = false">Закрыть</button>
        </div>
      </div>
    </Teleport>
  </AppShell>
</template>
