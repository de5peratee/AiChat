<script setup lang="ts">
import { Plus, Telescope } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppShell from '@/components/AppShell.vue';
import WorldCard from '@/components/WorldCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorState from '@/components/ErrorState.vue';
import SkeletonWorldGrid from '@/components/SkeletonWorldGrid.vue';
import { useWorldsStore } from '@/stores/worlds';
import type { WorldGenre } from '@/api/types';

const worlds = useWorldsStore();
const search = ref('');
let debounce: number | undefined;

const genres: Array<{ value: WorldGenre | ''; label: string }> = [
  { value: '', label: 'Все жанры' },
  { value: 'fantasy', label: 'Фэнтези' },
  { value: 'scifi', label: 'Sci-Fi' },
  { value: 'cyberpunk', label: 'Киберпанк' },
  { value: 'horror', label: 'Хоррор' },
  { value: 'romance', label: 'Романтика' },
  { value: 'history', label: 'История' },
  { value: 'custom', label: 'Другое' },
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
        <WorldCard v-for="(world, index) in worlds.items" :key="world.id" :world="world" :style="{ animationDelay: `${Math.min(index, 8) * 40}ms` }" />
      </div>

      <div v-if="worlds.meta.current_page < worlds.meta.last_page" class="mt-5 text-center">
        <button class="btn-ghost" @click="loadMore">Показать ещё</button>
      </div>
    </div>
  </AppShell>
</template>
