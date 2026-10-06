<script setup lang="ts">
import { AtSign, CalendarDays, Globe2, LogOut, MessageSquare, Settings as SettingsIcon, ShieldCheck, Sparkles, UserRound } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import AppShell from '@/components/AppShell.vue';
import MediaUploader from '@/components/MediaUploader.vue';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useWorldsStore } from '@/stores/worlds';
import { useChatStore } from '@/stores/chat';
import { apiErrorMessage } from '@/api/client';

const auth = useAuthStore();
const ui = useUiStore();
const worlds = useWorldsStore();
const chat = useChatStore();

const name = ref(auth.user?.name ?? '');
const avatarUrl = ref(auth.user?.avatar_url ?? '');
const saving = ref(false);

onMounted(() => {
  name.value = auth.user?.name ?? '';
  avatarUrl.value = auth.user?.avatar_url ?? '';
  void Promise.all([auth.loadPersonas(), worlds.load(), chat.loadChats()]).catch(() => ui.toast('Не удалось загрузить профиль', 'error'));
});

const memberSince = computed(() => {
  const raw = auth.user?.created_at;
  if (!raw) return null;
  const date = new Date(raw);
  return Number.isNaN(date.getTime()) ? null : new Intl.DateTimeFormat('ru-RU', { dateStyle: 'long' }).format(date);
});

async function saveProfile(): Promise<void> {
  const trimmed = name.value.trim();
  if (trimmed.length < 2) {
    ui.toast('Имя — минимум 2 символа.', 'error');
    return;
  }
  saving.value = true;
  try {
    await auth.updateProfile({ name: trimmed, avatar_url: avatarUrl.value.trim() || null });
    ui.toast('Профиль обновлён', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    saving.value = false;
  }
}

async function onAvatarChange(url: string | null): Promise<void> {
  avatarUrl.value = url ?? '';
  const trimmed = name.value.trim();
  if (trimmed.length < 2) return;
  saving.value = true;
  try {
    await auth.updateProfile({ name: trimmed, avatar_url: url });
    // Тост про успешную загрузку уже показал MediaUploader; здесь — только про удаление.
    if (url === null) ui.toast('Аватар удалён', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <h1 class="truncate text-sm font-semibold">Профиль</h1>
    </template>

    <div class="mx-auto h-full max-w-2xl space-y-5 overflow-y-auto p-4">
      <section class="card p-4">
        <div class="mb-3 min-w-0">
          <h2 class="truncate text-lg font-semibold">{{ auth.user?.name }}</h2>
          <p class="flex items-center gap-1 truncate text-sm text-muted"><AtSign class="h-3.5 w-3.5" />{{ auth.user?.email }}</p>
        </div>
        <MediaUploader
          :model-value="avatarUrl || null"
          upload-url="/media"
          label="Загрузить аватар"
          round
          @update:model-value="onAvatarChange"
        />

        <div class="mt-4 space-y-3">
          <label class="block text-sm">Имя
            <input v-model="name" class="input mt-1" minlength="2" maxlength="100" />
          </label>
          <button class="btn-primary" :disabled="saving" @click="saveProfile">{{ saving ? 'Сохраняем…' : 'Сохранить' }}</button>
        </div>
      </section>

      <section class="grid gap-3 sm:grid-cols-3">
        <RouterLink :to="{ name: 'worlds' }" class="card flex items-center gap-3 p-4 transition hover:border-accent/50">
          <Globe2 class="h-5 w-5 text-accent" />
          <div><p class="text-xl font-semibold">{{ worlds.items.length }}</p><p class="text-xs text-muted">миров</p></div>
        </RouterLink>
        <RouterLink :to="{ name: 'worlds' }" class="card flex items-center gap-3 p-4 transition hover:border-accent/50">
          <MessageSquare class="h-5 w-5 text-accent" />
          <div><p class="text-xl font-semibold">{{ chat.chats.length }}</p><p class="text-xs text-muted">чатов</p></div>
        </RouterLink>
        <RouterLink :to="{ name: 'settings', query: { tab: 'personas' } }" class="card flex items-center gap-3 p-4 transition hover:border-accent/50">
          <UserRound class="h-5 w-5 text-accent" />
          <div><p class="text-xl font-semibold">{{ auth.personas.length }}</p><p class="text-xs text-muted">персон</p></div>
        </RouterLink>
      </section>

      <section v-if="worlds.items.length" class="card space-y-2 p-4 text-sm">
        <h2 class="font-semibold">Последние миры</h2>
        <RouterLink
          v-for="world in worlds.items.slice(0, 3)"
          :key="world.id"
          :to="{ name: 'world-detail', params: { id: world.id } }"
          class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-accent/10"
        >
          <img v-if="world.cover_image_url" :src="world.cover_image_url" alt="" class="h-9 w-9 rounded-xl object-cover" />
          <span v-else class="grid h-9 w-9 place-items-center rounded-xl bg-accent/15 text-sm font-semibold">{{ world.title.charAt(0) }}</span>
          <span class="min-w-0 flex-1 truncate">{{ world.title }}</span>
        </RouterLink>
      </section>

      <section class="card space-y-2 p-4 text-sm">
        <h2 class="font-semibold">Аккаунт</h2>
        <p class="flex items-center gap-2 text-muted"><Sparkles class="h-4 w-4" />Тариф: <span class="chip">{{ auth.user?.plan === 'pro' ? 'Pro' : 'Free' }}</span></p>
        <p class="flex items-center gap-2" :class="auth.user?.age_confirmed ? 'text-emerald-500' : 'text-muted'">
          <ShieldCheck class="h-4 w-4" />{{ auth.user?.age_confirmed ? 'Возраст подтверждён (18+)' : 'Возраст не подтверждён' }}
        </p>
        <p v-if="memberSince" class="flex items-center gap-2 text-muted"><CalendarDays class="h-4 w-4" />С нами с {{ memberSince }}</p>
      </section>

      <section class="flex flex-wrap gap-2">
        <RouterLink :to="{ name: 'settings' }" class="btn-ghost"><SettingsIcon class="h-4 w-4" /> Настройки</RouterLink>
        <button class="btn-ghost border-rose-500/40 text-rose-400" @click="auth.logout()"><LogOut class="h-4 w-4" /> Выйти</button>
      </section>
    </div>
  </AppShell>
</template>
