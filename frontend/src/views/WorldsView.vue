<script setup lang="ts">
import { Plus, Telescope } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppShell from '@/components/AppShell.vue';
import WorldCard from '@/components/WorldCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorState from '@/components/ErrorState.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import SkeletonWorldGrid from '@/components/SkeletonWorldGrid.vue';
import WorldEditDrawer from '@/components/WorldEditDrawer.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import { GENRE_OPTIONS } from '@/lib/worldOptions';
import type { World, WorldGenre } from '@/api/types';

const worlds = useWorldsStore();
const auth = useAuthStore();
const ui = useUiStore();
const search = ref('');
let debounce: number | undefined;

const genres: Array<{ value: WorldGenre | ''; label: string }> = [
  { value: '', label: 'Все жанры' },
  ...GENRE_OPTIONS,
];

onMounted(() => void worlds.load());

watch(search, (value) => {
  window.clearTimeout(debounce);
  debounce = window.setTimeout(() => {
    worlds.filters.search = value;
    void worlds.load();
  }, 300);
});

watch(
  () => worlds.filters.genre,
  () => void worlds.load(),
);

function loadMore(): void {
  if (worlds.meta.current_page < worlds.meta.last_page) void worlds.load(worlds.meta.current_page + 1);
}

function isOwner(world: World): boolean {
  return world.owner_id === auth.user?.id;
}

const editWorld = ref<World | null>(null);
const deleteTarget = ref<World | null>(null);
const deleteChatsCount = ref(0);
const deleting = ref(false);

function openDelete(world: World): void {
  deleteTarget.value = world;
  deleteChatsCount.value = world.chats_count ?? 0;
}

async function confirmDelete(): Promise<void> {
  if (!deleteTarget.value) return;
  const world = deleteTarget.value;
  deleting.value = true;
  try {
    await worlds.remove(world.id, true);
    ui.toast('Мир удалён', 'success');
    deleteTarget.value = null;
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
      <h1 class="truncate text-sm font-semibold">Миры</h1>
    </template>

    <div class="h-full overflow-y-auto p-4">
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <input v-model="search" class="input max-w-xs" placeholder="Поиск: таверна, киберпанк…" aria-label="Поиск миров" />
        <select v-model="worlds.filters.genre" class="input max-w-40" aria-label="Жанр">
          <option v-for="genre in genres" :key="genre.value" :value="genre.value">{{ genre.label }}</option>
        </select>
        <RouterLink to="/worlds/new" data-tour="create-world" class="btn-primary ml-auto"><Plus class="h-4 w-4" /> Создать мир</RouterLink>
      </div>

      <SkeletonWorldGrid v-if="worlds.loading && !worlds.items.length" :count="6" />

      <ErrorState
        v-else-if="worlds.error"
        title="Миры не загрузились"
        :description="worlds.errorMessage || undefined"
        @retry="worlds.retry()"
      />

      <EmptyState
        v-else-if="!worlds.items.length"
        title="Здесь пока пусто"
        description="Создайте первый мир — задайте жанр, лор и персонажа. Конструктор займёт минуту."
        :icon="Telescope"
      >
        <RouterLink to="/worlds/new" class="btn-primary"><Plus class="h-4 w-4" /> Создать мир</RouterLink>
      </EmptyState>

      <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <WorldCard
          v-for="(world, index) in worlds.items"
          :key="world.id"
          :world="world"
          :is-owner="isOwner(world)"
          :style="{ animationDelay: `${Math.min(index, 8) * 40}ms` }"
          @edit="editWorld = world"
          @delete="openDelete(world)"
        />
      </div>

      <div v-if="worlds.meta.current_page < worlds.meta.last_page" class="mt-5 text-center">
        <button class="btn-ghost" @click="loadMore">Показать ещё</button>
      </div>
    </div>

    <ModalDialog :open="deleteTarget !== null" title="Удалить мир?" @close="deleteTarget = null">
      <p v-if="deleteChatsCount > 0" class="text-sm text-rose-400">
        В мире {{ deleteChatsCount }} чатов — они будут удалены вместе с миром.
      </p>
      <p v-else class="text-sm text-muted">Мир будет удалён вместе с персонажами, локациями и лором.</p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteTarget = null">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Удаляем…' : deleteChatsCount > 0 ? 'Удалить вместе с чатами' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>

    <WorldEditDrawer :open="editWorld !== null" :world="editWorld" @close="editWorld = null" />
  </AppShell>
</template>
