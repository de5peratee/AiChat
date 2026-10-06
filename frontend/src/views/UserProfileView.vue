<script setup lang="ts">
import { CalendarDays, UserRound } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import WorldCard from '@/components/WorldCard.vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorState from '@/components/ErrorState.vue';
import SkeletonWorldGrid from '@/components/SkeletonWorldGrid.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import { api, apiErrorMessage } from '@/api/client';
import { useWorldsStore } from '@/stores/worlds';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import type { PublicUser, World } from '@/api/types';

const route = useRoute();
const router = useRouter();
const worlds = useWorldsStore();
const auth = useAuthStore();
const ui = useUiStore();

const userId = computed(() => Number(route.params.id));
const profile = ref<PublicUser | null>(null);
const items = ref<World[]>([]);
const loading = ref(true);
const notFound = ref(false);
const error = ref(false);

const isMe = computed(() => profile.value?.id === auth.user?.id);
const joinedAt = computed(() => {
  const raw = profile.value?.created_at;
  if (!raw) return '';
  return new Date(raw).toLocaleDateString('ru-RU', { year: 'numeric', month: 'long' });
});

async function load(): Promise<void> {
  loading.value = true;
  error.value = false;
  notFound.value = false;
  try {
    const [user, list] = await Promise.all([
      api.get<{ data: PublicUser }>(`/users/${userId.value}`),
      worlds.listByOwner(userId.value),
    ]);
    profile.value = user.data.data;
    items.value = list;
  } catch (err) {
    const status = (err as { response?: { status?: number } }).response?.status;
    if (status === 404) notFound.value = true;
    else error.value = true;
  } finally {
    loading.value = false;
  }
}

onMounted(load);

async function copyWorld(world: World): Promise<void> {
  try {
    const copy = await worlds.fork(world.id);
    ui.toast('Мир скопирован себе', 'success');
    await router.push({ name: 'world-detail', params: { id: copy.id } });
  } catch (err) {
    ui.toast(apiErrorMessage(err), 'error');
  }
}

const deleteTarget = ref<World | null>(null);
const deleting = ref(false);

async function confirmDelete(): Promise<void> {
  if (!deleteTarget.value) return;
  const world = deleteTarget.value;
  deleting.value = true;
  try {
    await worlds.remove(world.id, true);
    items.value = items.value.filter((w) => w.id !== world.id);
    deleteTarget.value = null;
    ui.toast('Мир удалён', 'success');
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
      <h1 class="truncate text-sm font-semibold">Профиль автора</h1>
    </template>

    <div class="h-full overflow-y-auto p-4">
      <div v-if="loading" class="space-y-4">
        <div class="h-24 animate-pulse rounded-2xl bg-edge/40" />
        <SkeletonWorldGrid :count="3" />
      </div>

      <EmptyState
        v-else-if="notFound"
        title="Профиль не найден"
        description="Возможно, пользователь удалён."
        :icon="UserRound"
      />

      <ErrorState
        v-else-if="error"
        title="Не удалось загрузить профиль"
        @retry="load"
      />

      <template v-else-if="profile">
        <header class="card mb-5 flex flex-wrap items-center gap-4 p-4">
          <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-accent to-accent-2 text-xl font-semibold text-accent-ink">
            <img v-if="profile.avatar_url" :src="profile.avatar_url" alt="" class="h-full w-full object-cover" />
            <template v-else>{{ profile.name?.[0]?.toUpperCase() ?? '?' }}</template>
          </span>
          <div class="min-w-0 flex-1">
            <h2 class="truncate text-xl font-semibold">{{ profile.name }}</h2>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
              <span>{{ items.length }} {{ items.length === 1 ? 'публичный мир' : 'публичных миров' }}</span>
              <span v-if="joinedAt" class="flex items-center gap-1"><CalendarDays class="h-3.5 w-3.5" /> с {{ joinedAt }}</span>
            </p>
          </div>
          <RouterLink v-if="isMe" to="/profile" class="btn-ghost">Редактировать профиль</RouterLink>
        </header>

        <EmptyState
          v-if="!items.length"
          title="Публичных миров нет"
          description="Автор пока не опубликовал ни одного мира."
        />

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          <WorldCard
            v-for="(world, index) in items"
            :key="world.id"
            :world="world"
            :is-owner="isMe"
            :style="{ animationDelay: `${Math.min(index, 8) * 40}ms` }"
            @delete="deleteTarget = world"
            @copy="copyWorld"
          />
        </div>
      </template>
    </div>

    <ModalDialog :open="deleteTarget !== null" title="Удалить мир?" @close="deleteTarget = null">
      <p class="text-sm text-muted">
        Мир «{{ deleteTarget?.title }}» будет удалён вместе с персонажами, локациями, лором и чатами.
      </p>
      <div class="mt-4 flex justify-end gap-2">
        <button class="btn-ghost" :disabled="deleting" @click="deleteTarget = null">Отмена</button>
        <button class="btn-primary bg-rose-600 text-white hover:bg-rose-500" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Удаляем…' : 'Удалить' }}
        </button>
      </div>
    </ModalDialog>
  </AppShell>
</template>
