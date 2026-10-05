<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useUiStore } from '@/stores/ui';
import { useChatStore } from '@/stores/chat';
import { api } from '@/api/client';
import type { World } from '@/api/types';

interface PaletteItem {
  id: string;
  label: string;
  hint: string;
  action: () => void;
}

const ui = useUiStore();
const chat = useChatStore();
const router = useRouter();

const query = ref('');
const chatResults = ref<Array<{ id: number; title: string }>>([]);
const worldResults = ref<World[]>([]);
const activeIndex = ref(0);
let debounce: number | undefined;

const items = computed<PaletteItem[]>(() => [
  ...worldResults.value.map((w) => ({
    id: `world-${w.id}`,
    label: w.title,
    hint: `мир · ${w.genre}`,
    action: () => void router.push({ name: 'world-detail', params: { id: w.id } }),
  })),
  ...chatResults.value.map((c) => ({
    id: `chat-${c.id}`,
    label: c.title,
    hint: 'чат',
    action: () => void router.push({ name: 'chat', params: { id: c.id } }),
  })),
]);

function onGlobalKeydown(event: KeyboardEvent): void {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault();
    ui.commandPaletteOpen = !ui.commandPaletteOpen;
  }
  if (event.key === 'Escape') ui.commandPaletteOpen = false;
}

function onPaletteKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowDown') {
    event.preventDefault();
    activeIndex.value = Math.min(activeIndex.value + 1, items.value.length - 1);
  } else if (event.key === 'ArrowUp') {
    event.preventDefault();
    activeIndex.value = Math.max(activeIndex.value - 1, 0);
  } else if (event.key === 'Enter') {
    const item = items.value[activeIndex.value];
    if (item) {
      item.action();
      ui.commandPaletteOpen = false;
    }
  }
}

async function runSearch(value: string): Promise<void> {
  if (value.trim().length < 2) {
    chatResults.value = [];
    worldResults.value = [];
    return;
  }
  const [chats] = await Promise.all([
    chat.searchChats(value).catch(() => []),
    api
      .get<{ data: World[] }>('/worlds', { params: { search: value, per_page: 6 } })
      .then(({ data }) => {
        worldResults.value = data.data;
      })
      .catch(() => {
        worldResults.value = [];
      }),
  ]);
  chatResults.value = chats;
  activeIndex.value = 0;
}

watch(query, (value) => {
  window.clearTimeout(debounce);
  debounce = window.setTimeout(() => void runSearch(value), 300);
});

watch(
  () => ui.commandPaletteOpen,
  (open) => {
    if (open) {
      query.value = '';
      chatResults.value = [];
      worldResults.value = [];
      activeIndex.value = 0;
    }
  },
);

onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onGlobalKeydown);
  window.clearTimeout(debounce);
});
</script>

<template>
  <Teleport to="body">
    <Transition enter-active-class="transition duration-150" enter-from-class="opacity-0" leave-active-class="transition duration-150" leave-to-class="opacity-0">
      <div v-if="ui.commandPaletteOpen" class="fixed inset-0 z-50 flex items-start justify-center bg-black/60 p-4 pt-[15vh]" @mousedown.self="ui.commandPaletteOpen = false">
        <div class="card w-full max-w-xl overflow-hidden shadow-2xl" role="dialog" aria-modal="true" aria-label="Глобальный поиск">
          <input
            v-model="query"
            class="w-full border-b border-edge bg-transparent px-4 py-3 text-sm outline-none"
            placeholder="Поиск по чатам и мирам…"
            autofocus
            @keydown="onPaletteKeydown"
          />
          <ul v-if="items.length" class="max-h-80 overflow-y-auto p-2">
            <li v-for="(item, index) in items" :key="item.id">
              <button
                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm"
                :class="index === activeIndex ? 'bg-accent/20' : 'hover:bg-edge/40'"
                @mouseenter="activeIndex = index"
                @click="item.action(); ui.commandPaletteOpen = false"
              >
                <span class="truncate">{{ item.label }}</span>
                <span class="ml-3 shrink-0 text-xs text-muted">{{ item.hint }}</span>
              </button>
            </li>
          </ul>
          <p v-else class="px-4 py-6 text-center text-sm text-muted">
            {{ query.length < 2 ? 'Введите минимум 2 символа — найдём чаты и миры.' : 'Ничего не найдено. Попробуйте другое слово.' }}
          </p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
