<script setup lang="ts">
import { ChevronRight, Crown, Globe2, PanelLeftClose, PanelLeftOpen, Pencil, Pin, Plus, Settings, Settings2, Trash2, UserRound } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useUiStore } from '@/stores/ui';
import { useChatStore } from '@/stores/chat';
import { useWorldsStore } from '@/stores/worlds';
import { useAuthStore } from '@/stores/auth';
import { apiErrorMessage, errorCode } from '@/api/client';
import { applyOrder, reorderIds } from '@/lib/sidebarOrder';
import ChatSettingsDrawer from '@/components/ChatSettingsDrawer.vue';
import ErrorState from '@/components/ErrorState.vue';
import LoadingSkeleton from '@/components/LoadingSkeleton.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import type { Chat, World } from '@/api/types';

const props = withDefaults(defineProps<{ forceExpanded?: boolean }>(), { forceExpanded: false });

const ui = useUiStore();
const chat = useChatStore();
const worlds = useWorldsStore();
const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const newChatOpen = ref(false);
const creating = ref(false);
const deleteTarget = ref<Chat | null>(null);
const deleting = ref(false);
const settingsChat = ref<Chat | null>(null);
const deleteWorld = ref<World | null>(null);
const deleteWorldChats = ref(0);
const deletingWorld = ref(false);

function isWorldOwner(world: World): boolean {
  return world.owner_id === auth.user?.id;
}

function askDeleteWorld(world: World): void {
  deleteWorld.value = world;
  deleteWorldChats.value = world.chats_count ?? 0;
}

async function confirmDeleteWorld(): Promise<void> {
  if (!deleteWorld.value) return;
  const world = deleteWorld.value;
  deletingWorld.value = true;
  try {
    await worlds.remove(world.id, true);
    ui.toast('Мир удалён', 'success');
    deleteWorld.value = null;
    if (route.name === 'world-detail' && Number(route.params.id) === world.id) {
      await router.push({ name: 'worlds' });
    }
  } catch (error) {
    const payload = (error as { response?: { data?: { chats_count?: number } } }).response?.data;
    if (payload?.chats_count) deleteWorldChats.value = payload.chats_count;
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    deletingWorld.value = false;
  }
}

/** В мобильном drawer сайдбар всегда развёрнут (сворачивание — только desktop) */
const collapsed = computed(() => !props.forceExpanded && ui.sidebarCollapsed);

const orderedChats = computed(() => applyOrder(chat.chats, ui.sidebarOrder.chats));
const pinnedChats = computed(() => orderedChats.value.filter((c) => c.is_pinned));
const recentChats = computed(() => orderedChats.value.filter((c) => !c.is_pinned));

const orderedWorlds = computed(() => applyOrder(worlds.items, ui.sidebarOrder.worlds));
const sidebarWorlds = computed(() => orderedWorlds.value.slice(0, 6));

const dragChatId = ref<number | null>(null);
const dragOverChatId = ref<number | null>(null);
const dragWorldId = ref<number | null>(null);
const dragOverWorldId = ref<number | null>(null);

function dropChat(targetId: number): void {
  if (dragChatId.value !== null && dragChatId.value !== targetId) {
    ui.setChatOrder(reorderIds(orderedChats.value.map((c) => c.id), dragChatId.value, targetId));
  }
  endDragChat();
}

function dropWorld(targetId: number): void {
  if (dragWorldId.value !== null && dragWorldId.value !== targetId) {
    ui.setWorldOrder(reorderIds(orderedWorlds.value.map((w) => w.id), dragWorldId.value, targetId));
  }
  endDragWorld();
}

function endDragChat(): void {
  dragChatId.value = null;
  dragOverChatId.value = null;
}

function endDragWorld(): void {
  dragWorldId.value = null;
  dragOverWorldId.value = null;
}

function isActiveChat(item: Chat): boolean {
  return route.name === 'chat' && Number(route.params.id) === item.id;
}

onMounted(async () => {
  await Promise.all([chat.loadChats(), worlds.load(), chat.loadProviders()]);
});

async function createChatIn(worldId: number): Promise<void> {
  creating.value = true;
  try {
    const created = await chat.createChat({ world_id: worldId });
    newChatOpen.value = false;
    await chat.loadChats();
    await router.push({ name: 'chat', params: { id: created.id } });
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

async function togglePin(item: Chat): Promise<void> {
  try {
    await chat.togglePin(item.id);
  } catch {
    ui.toast('Не удалось изменить закрепление.', 'error');
  }
}

async function confirmDelete(): Promise<void> {
  if (!deleteTarget.value) return;

  const id = deleteTarget.value.id;
  deleting.value = true;
  try {
    await chat.deleteChat(id);
    deleteTarget.value = null;
    if (route.name === 'chat' && Number(route.params.id) === id) {
      await router.push({ name: 'worlds' });
    }
  } catch {
    ui.toast('Не удалось удалить чат.', 'error');
  } finally {
    deleting.value = false;
  }
}

function planLabel(): string {
  return auth.user?.plan === 'pro' ? 'Pro' : 'Free';
}
</script>

<template>
  <aside
    class="relative flex h-full shrink-0 flex-col border-r border-edge bg-surface/60 transition-[width] duration-200"
    :class="collapsed ? 'w-[72px]' : 'w-[280px]'"
    aria-label="Навигация"
  >
    <div class="flex h-full min-h-0 flex-col overflow-hidden">
      <!-- Бренд -->
      <div class="flex items-center px-3 py-3">
        <RouterLink v-if="!collapsed" to="/worlds" class="min-w-0 flex-1" aria-label="Sopire">
          <img src="/img/logo-light.svg" alt="Sopire" class="h-7 w-auto dark:hidden" />
          <img src="/img/logo-dark.svg" alt="Sopire" class="hidden h-7 w-auto dark:block" />
        </RouterLink>
        <RouterLink v-else to="/worlds" class="mx-auto" aria-label="Sopire">
          <img src="/img/icon-light.svg" alt="Sopire" class="h-9 w-9 dark:hidden" />
          <img src="/img/icon-dark.svg" alt="Sopire" class="hidden h-9 w-9 dark:block" />
        </RouterLink>
      </div>

      <div class="px-3" data-tour="new-chat">
        <button class="btn-primary w-full" @click="newChatOpen = true">
          <Plus class="h-4 w-4" /><span v-if="!collapsed">Новый чат</span>
        </button>
      </div>

      <nav class="mt-3 flex-1 space-y-4 overflow-y-auto px-3 pb-3">
        <template v-if="!collapsed">
          <!-- Чаты -->
          <section data-tour="chats" class="space-y-0.5">
            <h3 class="flex items-center gap-1.5 px-1 pb-1 text-xs uppercase tracking-wide text-muted" title="Перетащите чат, чтобы изменить порядок">
              <Pin class="h-3 w-3" /> Чаты
            </h3>

            <LoadingSkeleton v-if="chat.chatsLoading && !chat.chats.length" :rows="4" variant="line" />

            <ErrorState
              v-else-if="chat.chatsError"
              title="Чаты не загрузились"
              :description="chat.chatsErrorMessage || undefined"
              class="!py-4"
              @retry="chat.retryChats()"
            />

            <p v-else-if="!chat.chats.length" class="px-1 text-xs text-muted">Пока нет чатов.</p>

            <template v-else>
              <div v-if="pinnedChats.length" class="mb-1 space-y-0.5 rounded-xl bg-accent/5 p-1">
                <RouterLink
                  v-for="item in pinnedChats"
                  :key="`pin-${item.id}`"
                  :to="{ name: 'chat', params: { id: item.id } }"
                  draggable="true"
                  class="group flex cursor-grab items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition"
                  :class="[isActiveChat(item) ? 'bg-accent/15 font-medium text-ink' : 'hover:bg-edge/40', dragOverChatId === item.id && dragChatId !== item.id ? 'ring-1 ring-accent' : '']"
                  @dragstart="dragChatId = item.id"
                  @dragover.prevent="dragOverChatId = item.id"
                  @drop.prevent="dropChat(item.id)"
                  @dragend="endDragChat"
                >
                  <Pin class="h-3.5 w-3.5 shrink-0 fill-current text-accent" />
                  <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
                  <button
                    class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-accent"
                    :aria-label="`Настройки чата ${item.title}`"
                    @click.prevent.stop="settingsChat = item"
                  >
                    <Settings2 class="h-3.5 w-3.5" />
                  </button>
                  <button
                    class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-ink"
                    :aria-label="`Открепить чат ${item.title}`"
                    @click.prevent.stop="togglePin(item)"
                  >
                    <Pin class="h-3.5 w-3.5" />
                  </button>
                  <button
                    class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-rose-500"
                    :aria-label="`Удалить чат ${item.title}`"
                    @click.prevent.stop="deleteTarget = item"
                  >
                    <Trash2 class="h-3.5 w-3.5" />
                  </button>
                </RouterLink>
              </div>

              <RouterLink
                v-for="item in recentChats"
                :key="item.id"
                :to="{ name: 'chat', params: { id: item.id } }"
                draggable="true"
                class="group flex cursor-grab items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition"
                :class="[isActiveChat(item) ? 'bg-accent/15 font-medium text-ink' : 'text-muted hover:bg-edge/40 hover:text-ink', dragOverChatId === item.id && dragChatId !== item.id ? 'ring-1 ring-accent' : '']"
                @dragstart="dragChatId = item.id"
                @dragover.prevent="dragOverChatId = item.id"
                @drop.prevent="dropChat(item.id)"
                @dragend="endDragChat"
              >
                <span class="min-w-0 flex-1 truncate">{{ item.title }}</span>
                <button
                  class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-accent"
                  :aria-label="`Настройки чата ${item.title}`"
                  @click.prevent.stop="settingsChat = item"
                >
                  <Settings2 class="h-3.5 w-3.5" />
                </button>
                <button
                  class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-accent"
                  :aria-label="`Закрепить чат ${item.title}`"
                  @click.prevent.stop="togglePin(item)"
                >
                  <Pin class="h-3.5 w-3.5" />
                </button>
                <button
                  class="shrink-0 text-muted opacity-0 transition group-hover:opacity-100 hover:text-rose-500"
                  :aria-label="`Удалить чат ${item.title}`"
                  @click.prevent.stop="deleteTarget = item"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </RouterLink>
            </template>
          </section>

          <!-- Миры -->
          <div class="border-t border-edge/70" role="separator" aria-hidden="true" />
          <section data-tour="worlds" class="space-y-0.5">
            <h3 class="flex items-center gap-1.5 px-1 pb-1 text-xs uppercase tracking-wide text-muted" title="Перетащите мир, чтобы изменить порядок">
              <Globe2 class="h-3 w-3" /> Мои миры
            </h3>
            <RouterLink
              v-for="world in sidebarWorlds"
              :key="world.id"
              :to="{ name: 'world-detail', params: { id: world.id } }"
              draggable="true"
              class="group flex cursor-grab items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-muted transition hover:bg-edge/40 hover:text-ink"
              :class="dragOverWorldId === world.id && dragWorldId !== world.id ? 'ring-1 ring-accent' : ''"
              @dragstart="dragWorldId = world.id"
              @dragover.prevent="dragOverWorldId = world.id"
              @drop.prevent="dropWorld(world.id)"
              @dragend="endDragWorld"
            >
              <span class="grid h-5 w-5 shrink-0 place-items-center rounded-md bg-gradient-to-br from-accent/20 to-accent-2/20 text-[10px] font-semibold uppercase text-accent">
                {{ world.title.charAt(0) }}
              </span>
              <span class="min-w-0 flex-1 truncate">{{ world.title }}</span>
              <button
                v-if="isWorldOwner(world)"
                class="shrink-0 text-muted transition hover:text-accent"
                :aria-label="`Редактировать мир ${world.title}`"
                @click.prevent.stop="router.push({ name: 'world-edit', params: { id: world.id } })"
              >
                <Pencil class="h-3.5 w-3.5" />
              </button>
              <button
                v-if="isWorldOwner(world)"
                class="shrink-0 text-muted transition hover:text-rose-500"
                :aria-label="`Удалить мир ${world.title}`"
                @click.prevent.stop="askDeleteWorld(world)"
              >
                <Trash2 class="h-3.5 w-3.5" />
              </button>
            </RouterLink>
            <RouterLink to="/worlds" class="flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm text-accent transition hover:bg-edge/40">
              Все миры <ChevronRight class="h-3.5 w-3.5" />
            </RouterLink>
          </section>
        </template>

        <template v-else>
          <RouterLink to="/worlds" class="block rounded-lg py-2 text-center transition hover:bg-edge/40" aria-label="Миры"><Globe2 class="mx-auto h-4 w-4" /></RouterLink>
          <RouterLink to="/profile" class="block rounded-lg py-2 text-center transition hover:bg-edge/40" aria-label="Профиль"><UserRound class="mx-auto h-4 w-4" /></RouterLink>
          <RouterLink to="/settings" class="block rounded-lg py-2 text-center transition hover:bg-edge/40" aria-label="Настройки"><Settings class="mx-auto h-4 w-4" /></RouterLink>
        </template>
      </nav>

      <!-- Профиль + настройки -->
      <div class="border-t border-edge p-3">
        <div v-if="!collapsed" class="flex items-center gap-2">
          <RouterLink
            to="/profile"
            data-tour="profile"
            class="flex min-w-0 flex-1 items-center gap-2 rounded-xl px-1 py-1 transition hover:bg-edge/40"
          >
            <span class="grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-accent to-accent-2 text-xs font-semibold text-accent-ink">
              <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" alt="" class="h-full w-full object-cover" />
              <template v-else>{{ auth.user?.name?.[0]?.toUpperCase() ?? '?' }}</template>
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm">{{ auth.user?.name }}</span>
              <span class="block text-xs text-muted">{{ planLabel() }}</span>
            </span>
          </RouterLink>
          <RouterLink v-if="!auth.isPro" to="/pro" class="text-amber-500 transition hover:text-amber-400" aria-label="Sopire Pro"><Crown class="h-4 w-4" /></RouterLink>
          <RouterLink to="/settings" data-tour="settings" class="text-muted transition hover:text-ink" aria-label="Настройки"><Settings class="h-4 w-4" /></RouterLink>
        </div>

        <RouterLink v-else to="/profile" class="mx-auto grid h-8 w-8 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-accent to-accent-2 text-xs font-semibold text-accent-ink" aria-label="Профиль">
          <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" alt="" class="h-full w-full object-cover" />
          <template v-else>{{ auth.user?.name?.[0]?.toUpperCase() ?? '?' }}</template>
        </RouterLink>
      </div>
    </div>

    <!-- Ручка сворачивания: по центру правого края бара -->
    <button
      v-if="!forceExpanded"
      class="absolute -right-3.5 top-1/2 z-10 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-full border border-edge bg-surface text-muted shadow-glass transition hover:text-ink"
      :aria-label="collapsed ? 'Развернуть сайдбар' : 'Свернуть сайдбар'"
      @click="ui.toggleSidebar()"
    >
      <PanelLeftOpen v-if="collapsed" class="h-3.5 w-3.5" />
      <PanelLeftClose v-else class="h-3.5 w-3.5" />
    </button>

    <ModalDialog :open="newChatOpen" title="В каком мире начать?" @close="newChatOpen = false">
      <p v-if="!worlds.items.length" class="text-sm text-muted">
        Сначала создайте мир.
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
      <RouterLink to="/worlds/new" class="btn-ghost mt-3 w-full" @click="newChatOpen = false"><Plus class="h-4 w-4" /> Создать новый мир</RouterLink>
    </ModalDialog>

    <ModalDialog :open="deleteTarget !== null" title="Удалить чат?" @close="deleteTarget = null">
      <p class="text-sm text-muted">
        Чат «{{ deleteTarget?.title }}» будет удалён вместе с историей.
      </p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteTarget = null">Отмена</button>
        <button
          class="btn-primary bg-rose-600 text-white hover:bg-rose-500"
          :disabled="deleting"
          @click="confirmDelete"
        >
          {{ deleting ? 'Удаляем…' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>

    <ChatSettingsDrawer :open="settingsChat !== null" :chat="settingsChat" @close="settingsChat = null" />

    <ModalDialog :open="deleteWorld !== null" title="Удалить мир?" @close="deleteWorld = null">
      <p v-if="deleteWorldChats > 0" class="text-sm text-rose-400">
        В мире {{ deleteWorldChats }} чатов — они будут удалены вместе с миром.
      </p>
      <p v-else class="text-sm text-muted">Мир «{{ deleteWorld?.title }}» будет удалён вместе с персонажами, локациями и лором.</p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deletingWorld" @click="deleteWorld = null">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deletingWorld" @click="confirmDeleteWorld">
          {{ deletingWorld ? 'Удаляем…' : deleteWorldChats > 0 ? 'Удалить вместе с чатами' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>
  </aside>
</template>
