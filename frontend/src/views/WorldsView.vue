<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import { Plus, Telescope } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import WorldCard from '@/components/WorldCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorState from '@/components/ErrorState.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import SkeletonWorldGrid from '@/components/SkeletonWorldGrid.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import { GENRE_OPTIONS } from '@/lib/worldOptions';
import type { World, WorldGenre } from '@/api/types';

const worlds = useWorldsStore();
const auth = useAuthStore();
const ui = useUiStore();
const router = useRouter();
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

function isOwner(world: { owner_id: number }): boolean {
  return world.owner_id === auth.user?.id;
}

async function copyWorld(world: World): Promise<void> {
  try {
    const copy = await worlds.fork(world.id);
    ui.toast('Мир скопирован себе', 'success');
    await router.push({ name: 'world-detail', params: { id: copy.id } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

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
      <h1 class="truncate text-sm font-semibold">Каталог миров</h1>
    </template>

    <div class="h-full overflow-y-auto p-4">
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <input v-model="search" class="input max-w-xs" placeholder="Поиск: таверна, киберпанк…" aria-label="Поиск миров" />
        <UiSelect v-model="worlds.filters.genre" class="max-w-40" :options="genres" aria-label="Жанр" />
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
        description="Создайте первый мир: жанр, лор, персонаж."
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
          @delete="openDelete(world)"
          @copy="copyWorld"
        />
      </div>

      <div v-if="worlds.meta.current_page < worlds.meta.last_page" class="mt-5 text-center">
        <button class="btn-ghost" @click="loadMore">Показать ещё</button>
      </div>
    </div>

    <ModalDialog :open="deleteTarget !== null" title="Удалить мир?" @close="deleteTarget = null">
      <p v-if="deleteChatsCount > 0" class="text-sm text-rose-400">
        В мире {{ deleteChatsCount }} чатов — они удалятся вместе с ним.
      </p>
      <p v-else class="text-sm text-muted">Мир будет удалён вместе с персонажами, локациями и лором.</p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteTarget = null">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Удаляем…' : deleteChatsCount > 0 ? 'Удалить вместе с чатами' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>
  </AppShell>
</template>
