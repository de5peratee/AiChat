<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import { GitBranch, Globe2, MessageSquareDashed } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, apiErrorMessage } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import EmptyState from '@/components/EmptyState.vue';
import type { SharedWorld } from '@/api/types';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const ui = useUiStore();

const world = ref<SharedWorld | null>(null);
const state = ref<'loading' | 'ready' | 'gone' | 'missing'>('loading');
const selectedPersona = ref<number | null>(null);

const sharedPersonaOptions = computed(() =>
  (world.value?.personas ?? []).map((persona) => ({ value: String(persona.id), label: persona.name })),
);

onMounted(async () => {
  try {
    const { data } = await api.get<{ data: SharedWorld }>(`/s/${route.params.token}`);
    world.value = data.data;
    selectedPersona.value = data.data.personas[0]?.id ?? null;
    state.value = 'ready';
  } catch (error) {
    const status = (error as { response?: { status?: number } }).response?.status;
    state.value = status === 410 ? 'gone' : 'missing';
  }
});

async function startChat(): Promise<void> {
  if (!world.value) return;
  if (!auth.isAuthed) {
    await router.push({ name: 'login', query: { redirect: route.fullPath } });
    return;
  }
  try {
    const { data } = await api.post<{ data: { id: number } }>('/chats', {
      world_id: world.value.id,
      persona_id: selectedPersona.value,
    });
    await router.push({ name: 'chat', params: { id: data.data.id } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

async function fork(): Promise<void> {
  if (!world.value || !auth.isAuthed) {
    await router.push({ name: 'login', query: { redirect: route.fullPath } });
    return;
  }
  try {
    const { data } = await api.post<{ data: { id: number } }>(`/worlds/${world.value.id}/fork`);
    ui.toast('Мир склонирован.', 'success');
    await router.push({ name: 'world-detail', params: { id: data.data.id } });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}
</script>

<template>
  <div class="mx-auto max-w-4xl p-4 sm:p-6">
    <div v-if="state === 'loading'"><div class="h-64 animate-pulse rounded-2xl bg-edge/40" /></div>
    <EmptyState v-else-if="state === 'gone'" title="Ссылка истекла" description="Попросите автора выпустить новую." />
    <EmptyState v-else-if="state === 'missing'" title="Мир не найден" description="Ссылка отозвана или никогда не существовала." :icon="Globe2" />

    <template v-else-if="world">
      <header class="card overflow-hidden">
        <img v-if="world.cover_image_url" :src="world.cover_image_url" alt="" class="h-48 w-full object-cover" />
        <div v-else class="grid h-48 place-items-center bg-gradient-to-br from-accent/30 via-accent-2/20 to-surface">
          <Globe2 class="h-12 w-12 text-accent/60" />
        </div>
        <div class="p-5">
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-semibold">{{ world.title }}</h1>
            <span class="chip">{{ world.genre }}</span>
            <span v-if="world.nsfw" class="rounded-full bg-rose-600/90 px-2 py-0.5 text-xs text-white">18+</span>
          </div>
          <p v-if="world.tagline" class="mt-1 text-muted">{{ world.tagline }}</p>
          <p v-if="world.owner" class="mt-1 text-xs text-muted">Создатель: {{ world.owner.name }}</p>
          <p class="mt-3 whitespace-pre-wrap text-sm">{{ world.description }}</p>
          <div class="mt-3 flex flex-wrap gap-1">
            <span v-for="tag in world.tags" :key="tag" class="chip">{{ tag }}</span>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <UiSelect v-if="world.personas.length" :model-value="String(selectedPersona)" class="max-w-xs" :options="sharedPersonaOptions" aria-label="Персона" @update:model-value="(v) => (selectedPersona = Number(v))" />
            <button class="btn-primary" @click="startChat"><MessageSquareDashed class="h-4 w-4" /> Начать чат в этом мире</button>
            <button class="btn-ghost" @click="fork"><GitBranch class="h-4 w-4" /> Форкнуть себе</button>
          </div>
        </div>
      </header>

      <section v-if="world.personas.length" class="mt-5">
        <h2 class="mb-2 font-semibold">Персонажи</h2>
        <div class="grid gap-3 sm:grid-cols-2">
          <div v-for="persona in world.personas" :key="persona.id" class="card p-3">
            <h3 class="font-medium">{{ persona.name }}</h3>
            <p v-if="persona.tagline" class="text-sm text-muted">{{ persona.tagline }}</p>
            <p v-if="persona.description" class="mt-1 line-clamp-3 text-sm">{{ persona.description }}</p>
          </div>
        </div>
      </section>

      <section v-if="world.locations.length" class="mt-5">
        <h2 class="mb-2 font-semibold">Локации</h2>
        <div class="grid gap-3 sm:grid-cols-3">
          <div v-for="location in world.locations" :key="location.id" class="card p-3">
            <h3 class="text-sm font-medium">{{ location.name }} <span v-if="location.is_start" class="chip">старт</span></h3>
            <p class="mt-1 line-clamp-2 text-xs text-muted">{{ location.description }}</p>
          </div>
        </div>
      </section>
    </template>
  </div>
</template>
