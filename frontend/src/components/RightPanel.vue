<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import { ArrowRight, Brain, Trees } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import type { Chat, Location, LocationEvent, Persona, PromptTemplate, World } from '@/api/types';

const props = defineProps<{
  chat: Chat | null;
  world: World | null;
  persona: Persona | null;
  locations: Location[];
  events: LocationEvent[];
  templates: PromptTemplate[];
}>();

const emit = defineEmits<{
  move: [locationId: number];
  updateModel: [payload: { model?: string; prompt_template_id?: number; temperature?: number; top_p?: number; max_tokens?: number }];
  openMemory: [];
}>();

const tab = ref<'location' | 'world' | 'persona'>('location');
const examplesOpen = ref(false);
const selectedTemplate = ref<number | null>(props.chat?.prompt_snapshot?.source?.template_id as number ?? null);
const temperature = ref(Number(props.chat?.prompt_snapshot?.params?.temperature ?? 0.8));
const topP = ref(Number(props.chat?.prompt_snapshot?.params?.top_p ?? 1));
const maxTokens = ref(Number(props.chat?.prompt_snapshot?.params?.max_tokens ?? 1024));

const templateOptions = computed(() => [
  { value: '', label: 'По умолчанию' },
  ...props.templates.map((template) => ({
    value: String(template.id),
    label: `${template.name}${template.is_system ? ' · системный' : ''}`,
  })),
]);

// Панель переиспользуется при переходе между чатами — синхронизируем локальные поля с чатом.
watch(() => props.chat, (chat) => {
  selectedTemplate.value = (chat?.prompt_snapshot?.source?.template_id as number) ?? null;
  temperature.value = Number(chat?.prompt_snapshot?.params?.temperature ?? 0.8);
  topP.value = Number(chat?.prompt_snapshot?.params?.top_p ?? 1);
  maxTokens.value = Number(chat?.prompt_snapshot?.params?.max_tokens ?? 1024);
});

function onTemplateSelect(value: string): void {
  selectedTemplate.value = value ? Number(value) : null;
  emit('updateModel', { prompt_template_id: selectedTemplate.value ?? undefined });
}

const currentLocation = computed(() => props.locations.find((l) => l.id === props.chat?.current_location?.id) ?? null);
const otherLocations = computed(() => props.locations.filter((l) => l.id !== currentLocation.value?.id));

const definitionTokens = computed(() => Math.ceil((props.persona?.definition.length ?? 0) / 4));
const tokenZone = computed(() => {
  if (definitionTokens.value > 1500) return { label: 'over', cls: 'bg-rose-500' };
  if (definitionTokens.value >= 1000) return { label: 'warn', cls: 'bg-amber-400' };
  return { label: 'ok', cls: 'bg-emerald-500' };
});

function locationName(id: number | null): string {
  return props.locations.find((l) => l.id === id)?.name ?? '—';
}
</script>

<template>
  <aside class="flex h-full w-full flex-col border-l border-edge bg-surface/40 lg:w-[320px]" aria-label="Панель мира">
    <div class="flex gap-1 border-b border-edge p-2" role="tablist">
      <button
        v-for="t in [
          { key: 'location', label: 'Локация' },
          { key: 'world', label: 'Мир' },
          { key: 'persona', label: 'Персона' },
        ] as const"
        :key="t.key"
        role="tab"
        :aria-selected="tab === t.key"
        class="flex-1 rounded-lg px-2 py-1.5 text-sm"
        :class="tab === t.key ? 'bg-accent/20 text-ink' : 'text-muted hover:bg-edge/40'"
        @click="tab = t.key"
      >
        {{ t.label }}
      </button>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto p-3">
      <template v-if="tab === 'location'">
        <div class="card overflow-hidden">
          <img v-if="currentLocation?.image_url" :src="currentLocation.image_url" :alt="currentLocation.name" class="h-36 w-full object-cover" />
          <div v-else class="grid h-36 place-items-center bg-gradient-to-br from-accent/15 via-accent-2/10 to-surface/40 text-accent/70" aria-hidden="true"><Trees class="h-10 w-10" /></div>
          <div class="p-3">
            <h3 class="font-semibold">{{ currentLocation?.name ?? 'Локация не выбрана' }}</h3>
            <p class="mt-1 text-sm text-muted">{{ currentLocation?.description ?? 'Начните диалог — мир подскажет, где вы.' }}</p>
          </div>
        </div>

        <h4 class="mt-4 px-1 text-xs uppercase tracking-wide text-muted">Переместиться</h4>
        <div class="mt-1 space-y-1">
          <button
            v-for="location in otherLocations"
            :key="location.id"
            class="flex w-full items-center justify-between rounded-lg border border-edge px-3 py-2 text-left text-sm hover:border-accent/60"
            @click="emit('move', location.id)"
          >
            <span class="truncate">{{ location.name }}</span>
            <span class="inline-flex items-center gap-1 text-xs text-accent">Перейти <ArrowRight class="h-3 w-3" /></span>
          </button>
          <p v-if="!otherLocations.length" class="px-1 text-xs text-muted">В мире пока одна локация.</p>
        </div>

        <h4 class="mt-4 px-1 text-xs uppercase tracking-wide text-muted">Таймлайн</h4>
        <ol class="mt-1 space-y-2 border-l border-edge pl-3">
          <li v-for="event in events.slice().reverse()" :key="event.id" class="text-xs text-muted">
            <span class="text-ink">{{ locationName(event.from_location_id) }} → {{ locationName(event.to_location_id) }}</span>
            <span class="ml-1">({{ event.trigger }})</span>
            <p v-if="event.reason" class="truncate">{{ event.reason }}</p>
          </li>
          <li v-if="!events.length" class="text-xs text-muted">Перемещений ещё не было.</li>
        </ol>
      </template>

      <template v-else-if="tab === 'world'">
        <h3 class="font-semibold">{{ world?.title ?? chat?.world_title ?? 'Мир' }}</h3>
        <p v-if="world?.tagline" class="mt-1 text-sm text-muted">{{ world.tagline }}</p>
        <div class="mt-2 flex flex-wrap gap-1">
          <span v-if="world" class="chip">{{ world.genre }}</span>
          <span v-if="world" class="chip">тон: {{ world.tone }}</span>
          <span v-for="tag in world?.tags ?? []" :key="tag" class="chip">{{ tag }}</span>
        </div>
        <p class="mt-3 whitespace-pre-wrap text-sm">{{ world?.description }}</p>
        <template v-if="world?.rules">
          <h4 class="mt-3 px-1 text-xs uppercase tracking-wide text-muted">Правила</h4>
          <p class="mt-1 whitespace-pre-wrap text-sm text-muted">{{ world.rules }}</p>
        </template>
      </template>

      <template v-else>
        <div v-if="persona" class="text-center">
          <img v-if="persona.avatar_url" :src="persona.avatar_url" :alt="persona.name" class="mx-auto h-20 w-20 rounded-full object-cover" />
          <div v-else class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-accent to-accent-2 text-2xl text-accent-ink">
            {{ persona.name[0] }}
          </div>
          <h3 class="mt-2 font-semibold">{{ persona.name }}</h3>
          <p v-if="persona.tagline" class="text-sm text-muted">{{ persona.tagline }}</p>
        </div>
        <p v-else class="text-sm text-muted">Персона не выбрана.</p>

        <template v-if="persona">
          <p class="mt-3 text-sm">{{ persona.description }}</p>
          <h4 class="mt-3 text-xs uppercase tracking-wide text-muted">Характер</h4>
          <p class="text-sm">{{ persona.personality }}</p>
          <h4 class="mt-3 text-xs uppercase tracking-wide text-muted">Стиль речи</h4>
          <p class="text-sm text-muted">{{ persona.speaking_style }}</p>

          <button class="mt-3 flex w-full items-center justify-between rounded-lg border border-edge px-3 py-2 text-sm" @click="examplesOpen = !examplesOpen">
            Примеры диалогов <span>{{ examplesOpen ? '−' : '+' }}</span>
          </button>
          <div v-if="examplesOpen" class="mt-1 space-y-1 rounded-lg border border-edge p-2 text-sm">
            <p v-for="(example, index) in persona.dialogue_examples ?? []" :key="index" :class="example.role === 'assistant' ? '' : 'text-muted'">
              <strong>{{ example.role === 'assistant' ? persona.name : 'Вы' }}:</strong> {{ example.content }}
            </p>
          </div>

          <h4 class="mt-4 text-xs uppercase tracking-wide text-muted">Токены персоны</h4>
          <div class="mt-1 h-2 overflow-hidden rounded-full bg-edge/60">
            <div class="h-full" :class="tokenZone.cls" :style="{ width: `${Math.min(100, (definitionTokens / 1500) * 100)}%` }" />
          </div>
          <p class="mt-1 text-xs text-muted">{{ definitionTokens }} постоянных токенов ({{ tokenZone.label }})</p>
        </template>

        <h4 class="mt-4 text-xs uppercase tracking-wide text-muted">Формат промпта этого чата</h4>
        <UiSelect
          :model-value="String(selectedTemplate ?? '')"
          class="mt-1"
          :options="templateOptions"
          aria-label="Шаблон промта"
          @update:model-value="onTemplateSelect"
        />

        <label class="mt-3 block text-xs uppercase tracking-wide text-muted" for="temperature">Температура: {{ temperature.toFixed(2) }}</label>
        <input
          id="temperature"
          v-model.number="temperature"
          type="range"
          min="0"
          max="2"
          step="0.05"
          class="mt-1 w-full accent-[rgb(var(--accent))]"
          @change="emit('updateModel', { temperature })"
        >

        <label class="mt-3 block text-xs uppercase tracking-wide text-muted" for="top-p">Top-P: {{ topP.toFixed(2) }}</label>
        <input
          id="top-p"
          v-model.number="topP"
          type="range"
          min="0"
          max="1"
          step="0.05"
          class="mt-1 w-full accent-[rgb(var(--accent))]"
          @change="emit('updateModel', { top_p: topP })"
        >

        <label class="mt-3 block text-xs uppercase tracking-wide text-muted" for="max-tokens">Макс. токенов ответа</label>
        <input
          id="max-tokens"
          v-model.number="maxTokens"
          type="number"
          min="128"
          max="8000"
          step="128"
          class="input mt-1"
          aria-label="Максимум токенов ответа"
          @change="emit('updateModel', { max_tokens: maxTokens })"
        >

        <button class="btn-ghost mt-4 w-full" @click="emit('openMemory')"><Brain class="h-4 w-4" /> Память чата</button>
      </template>
    </div>
  </aside>
</template>
