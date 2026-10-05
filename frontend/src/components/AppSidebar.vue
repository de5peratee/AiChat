<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useUiStore } from '@/stores/ui';
import { useChatStore } from '@/stores/chat';
import { useWorldsStore } from '@/stores/worlds';
import { useAuthStore } from '@/stores/auth';
import { errorCode } from '@/api/client';
import ModalDialog from '@/components/ModalDialog.vue';

const ui = useUiStore();
const chat = useChatStore();
const worlds = useWorldsStore();
const auth = useAuthStore();
const router = useRouter();

const newChatOpen = ref(false);
const creating = ref(false);

const pinnedChats = computed(() => chat.chats.filter((c) => c.is_pinned));
const recentChats = computed(() => chat.chats.filter((c) => !c.is_pinned));

onMounted(async () => {
  await Promise.all([chat.loadChats(), worlds.load()]);
});

async function createChatIn(worldId: number): Promise<void> {
  creating.value = true;
  try {
    const { api } = await import('@/api/client');
    const { data } = await api.post<{ data: { id: number } }>('/chats', { world_id: worldId });
    newChatOpen.value = false;
    await chat.loadChats();
    await router.push({ name: 'chat', params: { id: data.data.id } });
  } catch (error) {
    if (errorCode(error) === 'AGE_CONFIRMATION_REQUIRED') {
      ui.openAgeGate(async () => createChatIn(worldId));
    } else {
      ui.toast('Не удалось создать чат — попробуйте ещё раз.', 'error');
    }
  } finally {
    creating.value = false;
  }
}

function planLabel(): string {
  return auth.user?.plan === 'pro' ? 'Pro' : 'Free';
}
</script>

<template>
  <aside
    class="flex h-full flex-col border-r border-edge bg-surface/60 transition-[width] duration-200"
    :class="ui.sidebarCollapsed ? 'w-[72px]' : 'w-[280px]'"
    aria-label="Навигация"
  >
    <div class="flex items-center gap-2 px-3 py-3">
      <RouterLink to="/worlds" class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-accent to-accent-2 text-white" aria-label="AI-Chat RPG">
        ✦
      </RouterLink>
      <template v-if="!ui.sidebarCollapsed">
        <span class="truncate font-semibold">AI-Chat RPG</span>
        <button class="ml-auto text-muted hover:text-ink" :aria-label="'Свернуть сайдбар'" @click="ui.toggleSidebar()">⟨</button>
      </template>
      <button v-else class="mx-auto text-muted hover:text-ink" aria-label="Развернуть сайдбар" @click="ui.toggleSidebar()">⟩</button>
    </div>

    <div class="px-3">
      <button class="btn-primary w-full" @click="newChatOpen = true">
        <span aria-hidden="true">＋</span><span v-if="!ui.sidebarCollapsed">Новый чат</span>
      </button>
    </div>

    <nav class="mt-3 flex-1 space-y-4 overflow-y-auto px-3 pb-3">
      <template v-if="!ui.sidebarCollapsed">
        <section v-if="pinnedChats.length">
          <h3 class="px-1 pb-1 text-xs uppercase tracking-wide text-muted">Закреплённые</h3>
          <RouterLink
            v-for="item in pinnedChats"
            :key="item.id"
            :to="{ name: 'chat', params: { id: item.id } }"
            class="block truncate rounded-lg px-2 py-1.5 text-sm hover:bg-edge/40"
          >
            📌 {{ item.title }}
          </RouterLink>
        </section>

        <section>
          <h3 class="px-1 pb-1 text-xs uppercase tracking-wide text-muted">Последние чаты</h3>
          <p v-if="!recentChats.length" class="px-1 text-xs text-muted">Начните первый диалог — он появится здесь.</p>
          <RouterLink
            v-for="item in recentChats"
            :key="item.id"
            :to="{ name: 'chat', params: { id: item.id } }"
            class="block truncate rounded-lg px-2 py-1.5 text-sm text-muted hover:bg-edge/40 hover:text-ink"
          >
            {{ item.title }}
          </RouterLink>
        </section>

        <section>
          <h3 class="px-1 pb-1 text-xs uppercase tracking-wide text-muted">Мои миры</h3>
          <RouterLink
            v-for="world in worlds.items.slice(0, 6)"
            :key="world.id"
            :to="{ name: 'world-detail', params: { id: world.id } }"
            class="block truncate rounded-lg px-2 py-1.5 text-sm text-muted hover:bg-edge/40 hover:text-ink"
          >
            🌍 {{ world.title }}
          </RouterLink>
          <RouterLink to="/worlds" class="block rounded-lg px-2 py-1.5 text-sm text-accent hover:bg-edge/40">Все миры →</RouterLink>
        </section>
      </template>

      <template v-else>
        <RouterLink to="/worlds" class="block rounded-lg py-2 text-center hover:bg-edge/40" aria-label="Миры">🌍</RouterLink>
        <RouterLink to="/settings" class="block rounded-lg py-2 text-center hover:bg-edge/40" aria-label="Настройки">⚙️</RouterLink>
      </template>
    </nav>

    <div class="border-t border-edge p-3">
      <div class="flex items-center gap-2">
        <div class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-accent to-accent-2 text-xs text-white">
          {{ auth.user?.name?.[0]?.toUpperCase() ?? '?' }}
        </div>
        <template v-if="!ui.sidebarCollapsed">
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm">{{ auth.user?.name }}</p>
            <p class="text-xs text-muted">{{ planLabel() }}</p>
          </div>
          <RouterLink to="/settings" class="text-muted hover:text-ink" aria-label="Настройки">⚙️</RouterLink>
          <button class="text-muted hover:text-ink" :aria-label="ui.theme === 'dark' ? 'Светлая тема' : 'Тёмная тема'" @click="ui.toggleTheme()">
            {{ ui.theme === 'dark' ? '☀️' : '🌙' }}
          </button>
        </template>
      </div>
    </div>

    <ModalDialog :open="newChatOpen" title="В каком мире начать?" @close="newChatOpen = false">
      <p v-if="!worlds.items.length" class="text-sm text-muted">
        Сначала создайте мир — это займёт минуту.
      </p>
      <div class="max-h-72 space-y-1 overflow-y-auto">
        <button
          v-for="world in worlds.items"
          :key="world.id"
          class="flex w-full items-center justify-between rounded-xl border border-edge px-3 py-2 text-left text-sm hover:border-accent/60 disabled:opacity-50"
          :disabled="creating"
          @click="createChatIn(world.id)"
        >
          <span class="truncate">{{ world.title }}</span>
          <span class="chip">{{ world.genre }}</span>
        </button>
      </div>
      <RouterLink to="/worlds/new" class="btn-ghost mt-3 w-full" @click="newChatOpen = false">＋ Создать новый мир</RouterLink>
    </ModalDialog>
  </aside>
</template>
