<script setup lang="ts">
import { computed } from 'vue';
import { Drama, ScrollText, Sparkles, Telescope } from 'lucide-vue-next';

const props = withDefaults(
  defineProps<{
    title?: string;
    tagline?: string;
    genreLabel?: string;
    toneLabel?: string;
    description?: string;
    rules?: string;
    personaDefinition?: string;
    tokens?: number;
    limit?: number;
  }>(),
  { title: '', tagline: '', genreLabel: '', toneLabel: '', description: '', rules: '', personaDefinition: '', tokens: 0, limit: 1500 },
);

const zone = computed(() => {
  if (props.tokens > props.limit) return 'over';
  if (props.tokens >= props.limit * 0.66) return 'warn';
  return 'ok';
});

const percent = computed(() => Math.min(100, Math.round((props.tokens / props.limit) * 100)));

const hasContent = computed(() => Boolean(props.title || props.description || props.personaDefinition));
</script>

<template>
  <section class="overflow-hidden rounded-2xl border border-edge bg-canvas/50">
    <header class="flex items-center justify-between gap-2 border-b border-edge bg-gradient-to-r from-accent/15 via-accent-2/10 to-transparent px-4 py-2.5">
      <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-muted">
        <Sparkles class="h-3.5 w-3.5 text-accent" /> Предпросмотр системного промпта
      </p>
      <span class="text-xs text-muted">{{ tokens }} / {{ limit }} токенов</span>
    </header>

    <div v-if="!hasContent" class="px-4 py-6 text-center text-sm text-muted">
      Начните заполнять поля — здесь соберётся то, что увидит модель.
    </div>

    <div v-else class="space-y-3 p-4 text-sm">
      <div class="flex flex-wrap items-center gap-2">
        <span class="flex items-center gap-1.5 font-semibold text-ink">
          <Telescope class="h-4 w-4 text-accent" /> {{ title || 'Без названия' }}
        </span>
        <span v-if="genreLabel" class="chip">{{ genreLabel }}</span>
        <span v-if="toneLabel" class="chip">тон: {{ toneLabel }}</span>
      </div>
      <p v-if="tagline" class="text-muted">{{ tagline }}</p>

      <div v-if="description" class="rounded-xl border border-edge/70 bg-surface/60 p-3">
        <p class="text-xs uppercase tracking-wide text-muted">Описание мира</p>
        <p class="mt-1 whitespace-pre-wrap text-ink/90">{{ description }}</p>
      </div>

      <div v-if="rules" class="rounded-xl border border-edge/70 bg-surface/60 p-3">
        <p class="flex items-center gap-1.5 text-xs uppercase tracking-wide text-muted">
          <ScrollText class="h-3 w-3" /> Правила мира
        </p>
        <p class="mt-1 whitespace-pre-wrap text-ink/90">{{ rules }}</p>
      </div>

      <div v-if="personaDefinition" class="rounded-xl border border-edge/70 bg-surface/60 p-3">
        <p class="flex items-center gap-1.5 text-xs uppercase tracking-wide text-muted">
          <Drama class="h-3 w-3" /> Персона
        </p>
        <p class="mt-1 whitespace-pre-wrap text-ink/90">{{ personaDefinition }}</p>
      </div>

      <div>
        <div class="h-1.5 overflow-hidden rounded-full bg-edge/60">
          <div
            class="h-full rounded-full transition-all duration-300"
            :class="zone === 'over' ? 'bg-rose-500' : zone === 'warn' ? 'bg-amber-400' : 'bg-emerald-500'"
            :style="{ width: `${percent}%` }"
          />
        </div>
        <p v-if="zone === 'over'" class="mt-1.5 text-xs text-rose-400">
          Слишком объёмно: сократите описание персоны до {{ limit }} токенов, иначе память просядет.
        </p>
      </div>
    </div>
  </section>
</template>
