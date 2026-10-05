<script setup lang="ts">
import { ChevronLeft, ChevronRight, WandSparkles } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useUiStore } from '@/stores/ui';
import { api, apiErrorMessage } from '@/api/client';
import type { Chat, WorldGenre } from '@/api/types';

const worlds = useWorldsStore();
const ui = useUiStore();
const router = useRouter();

const step = ref(1);
const generating = ref(false);
const saving = ref(false);

const draft = reactive({
  title: '',
  tagline: '',
  genre: 'fantasy' as WorldGenre,
  tags: 'cozy-mystery, enemies-to-lovers',
  tone: 'epic',
  description: '',
  rules: '',
  visibility: 'private' as 'private' | 'public' | 'unlisted',
  nsfw: false,
  personaName: 'Хранитель огня',
  personaTagline: 'Тот, кто ждал тебя у таверны',
  personaPersonality: 'Говорит негромко, замечает детали, держит слово.',
  personaStyle: 'Короткие фразы, тёплая ирония.',
  personaPitch: 'Я сижу у очага и помню всех, кто входил. Твой ход — рассказать, зачем ты здесь…',
  greeting1: 'Туман над таверной. Я поднимаю взгляд: «Ты пришёл, {{user}}?»',
  greeting2: 'Огонь трещит. «Ещё один странник. Или судьба?»',
  location1: 'Таверна «Якорь»',
  location2: 'Тёмный лес',
});

const genres: Array<{ value: WorldGenre; label: string }> = [
  { value: 'fantasy', label: 'Фэнтези' },
  { value: 'scifi', label: 'Sci-Fi' },
  { value: 'cyberpunk', label: 'Киберпанк' },
  { value: 'horror', label: 'Хоррор' },
  { value: 'romance', label: 'Романтика' },
  { value: 'history', label: 'История' },
  { value: 'custom', label: 'Другое' },
];

const definitionDraft = computed(() =>
  ['Ты — '.concat(draft.personaName, '.'), draft.personaPersonality, `Манера речи: ${draft.personaStyle}`, draft.personaPitch].join('\n\n'),
);
const definitionTokens = computed(() => Math.ceil(definitionDraft.value.length / 4));
const tokenZone = computed(() => (definitionTokens.value > 1500 ? 'over' : definitionTokens.value >= 1000 ? 'warn' : 'ok'));
const promptPreview = computed(() =>
  [
    `Мир «${draft.title || '…'}» (жанр: ${draft.genre}, тон: ${draft.tone}).`,
    draft.tagline,
    `Описание мира: ${draft.description || '…'}`,
    draft.rules ? `Правила мира: ${draft.rules}` : '',
    `Персона: ${definitionDraft.value}`,
  ]
    .filter(Boolean)
    .join('\n\n'),
);

function goNext(): void {
  if (step.value === 1 && draft.title.trim().length < 3) {
    ui.toast('Название — минимум 3 символа.', 'error');
    return;
  }
  if (step.value === 2 && draft.description.trim().length < 10) {
    ui.toast('Описание мира — минимум 10 символов.', 'error');
    return;
  }
  if (step.value === 3) {
    void finish();
    return;
  }
  step.value++;
}

async function generateLore(): Promise<void> {
  generating.value = true;
  try {
    const { data } = await api.post<{ data: { text: string } }>('/ai/lore-idea', {
      title: draft.title,
      genre: draft.genre,
      tone: draft.tone,
      description: draft.description || null,
    });
    draft.description = data.data.text;
    ui.toast('Лор сгенерирован — отредактируйте под себя.', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    generating.value = false;
  }
}

async function finish(): Promise<void> {
  if (tokenZone.value === 'over') {
    ui.toast('Слишком жирная персона: память посыпется. Сократите definition до 1500 токенов.', 'error');
    return;
  }
  saving.value = true;
  try {
    const world = await worlds.create({
      title: draft.title,
      tagline: draft.tagline,
      genre: draft.genre,
      tags: draft.tags.split(',').map((t) => t.trim()).filter(Boolean),
      tone: draft.tone,
      description: draft.description,
      rules: draft.rules || null,
      visibility: draft.visibility as 'private' | 'public' | 'unlisted',
      nsfw: draft.nsfw,
    });

    const persona = await worlds.createPersona(world.id, {
      name: draft.personaName,
      tagline: draft.personaTagline,
      personality: draft.personaPersonality,
      speaking_style: draft.personaStyle,
      description: draft.personaPitch,
      greetings: [draft.greeting1, draft.greeting2],
    });

    const location1 = await worlds.createLocation(world.id, {
      name: draft.location1,
      description: 'Тёплый свет, запах дыма и эля; у очага всегда найдётся место страннику.',
      is_start: true,
    });
    await worlds.createLocation(world.id, {
      name: draft.location2,
      description: 'Стволы смыкаются над тропой, туман пахнет хвоей и железом.',
      entry_condition: 'Показывать, если герой ушёл с дороги.',
    });
    await worlds.createLore(world.id, {
      title: 'Законы мира',
      content: 'Магия требует произнесённых слов; ложь, сказанная трижды, становится правдой.',
      keywords: ['магия', 'закон'],
      always_on: true,
    });
    void location1;

    const { data } = await api.post<{ data: Chat }>('/chats', { world_id: world.id, persona_id: persona.id });
    await router.push({ name: 'chat', params: { id: data.data.id } });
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
      <h1 class="truncate text-sm font-semibold">Новый мир — шаг {{ step }} из 3</h1>
    </template>

    <div class="h-full overflow-y-auto p-4">
      <div class="mx-auto max-w-3xl">
        <ol class="mb-5 flex gap-2 text-xs text-muted">
          <li :class="step >= 1 ? 'text-accent' : ''">1 · База</li>
          <li :class="step >= 2 ? 'text-accent' : ''">2 · Лор и правила</li>
          <li :class="step >= 3 ? 'text-accent' : ''">3 · Персона и локации</li>
        </ol>

        <div v-if="step === 1" data-tour="wizard-basics" class="card space-y-3 p-4">
          <label class="block text-sm">Название <input v-model="draft.title" class="input mt-1" maxlength="150" placeholder="Неоновый Эдо" /></label>
          <label class="block text-sm">Tagline <input v-model="draft.tagline" class="input mt-1" maxlength="120" placeholder="Хук-билборд до 120 символов" /></label>
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm">Жанр
              <select v-model="draft.genre" class="input mt-1">
                <option v-for="genre in genres" :key="genre.value" :value="genre.value">{{ genre.label }}</option>
              </select>
            </label>
            <label class="block text-sm">Тон <input v-model="draft.tone" class="input mt-1" placeholder="epic / dark / light" /></label>
          </div>
          <label class="block text-sm">Теги (через запятую) <input v-model="draft.tags" class="input mt-1" placeholder="cozy-mystery, enemies-to-lovers" /></label>
        </div>

        <div v-else-if="step === 2" data-tour="wizard-lore" class="card space-y-3 p-4">
          <label class="block text-sm">Описание мира
            <textarea v-model="draft.description" class="input mt-1 min-h-32" placeholder="Город, где таверна у канала прячет древний сервер…" />
          </label>
          <button class="btn-ghost" :disabled="generating || draft.title.length < 2" @click="generateLore">
            <WandSparkles class="h-4 w-4" :class="{ 'animate-pulse-soft': generating }" />
            {{ generating ? 'Генерируем…' : 'Сгенерировать лор с ИИ' }}
          </button>
          <label class="block text-sm">Правила мира
            <textarea v-model="draft.rules" class="input mt-1 min-h-20" placeholder="Магия требует слов. Без лишней жестокости." />
          </label>
          <div class="rounded-xl border border-edge bg-canvas/60 p-3">
            <p class="text-xs uppercase tracking-wide text-muted">Live-превью system prompt</p>
            <pre class="mt-2 max-h-40 overflow-y-auto whitespace-pre-wrap text-xs text-muted">{{ promptPreview }}</pre>
          </div>
        </div>

        <div v-else data-tour="wizard-persona" class="space-y-4">
          <div class="card space-y-3 p-4">
            <h3 class="font-semibold">Персона</h3>
            <div class="grid gap-3 sm:grid-cols-2">
              <label class="block text-sm">Имя <input v-model="draft.personaName" class="input mt-1" maxlength="100" /></label>
              <label class="block text-sm">Tagline <input v-model="draft.personaTagline" class="input mt-1" maxlength="80" /></label>
            </div>
            <label class="block text-sm">Характер (конкретные детали с глаголами)
              <textarea v-model="draft.personaPersonality" class="input mt-1 min-h-20" />
            </label>
            <label class="block text-sm">Манера речи <input v-model="draft.personaStyle" class="input mt-1" maxlength="255" /></label>
            <label class="block text-sm">Питч от первого лица (≤500)
              <textarea v-model="draft.personaPitch" class="input mt-1 min-h-20" maxlength="500" />
            </label>
            <label class="block text-sm">Приветствие 1 <input v-model="draft.greeting1" class="input mt-1" maxlength="4096" /></label>
            <label class="block text-sm">Приветствие 2 <input v-model="draft.greeting2" class="input mt-1" maxlength="4096" /></label>

            <div>
              <div class="flex items-center justify-between text-xs text-muted">
                <span>Токены definition</span>
                <span>{{ definitionTokens }} / 1500</span>
              </div>
              <div class="mt-1 h-2 overflow-hidden rounded-full bg-edge/60">
                <div
                  class="h-full"
                  :class="tokenZone === 'over' ? 'bg-rose-500' : tokenZone === 'warn' ? 'bg-amber-400' : 'bg-emerald-500'"
                  :style="{ width: `${Math.min(100, (definitionTokens / 1500) * 100)}%` }"
                />
              </div>
              <p v-if="tokenZone === 'over'" class="mt-1 text-xs text-rose-400">
                Память посыпется: сократите definition до 1500 постоянных токенов (урок Janitor hard max 2000).
              </p>
            </div>
          </div>

          <div class="card space-y-3 p-4">
            <h3 class="font-semibold">Локации</h3>
            <label class="block text-sm">Стартовая локация <input v-model="draft.location1" class="input mt-1" /></label>
            <label class="block text-sm">Вторая локация <input v-model="draft.location2" class="input mt-1" /></label>
          </div>

          <div class="card space-y-3 p-4">
            <h3 class="font-semibold">Видимость</h3>
            <select v-model="draft.visibility" class="input" aria-label="Видимость">
              <option value="private">Приватный — только для меня</option>
              <option value="unlisted">По ссылке</option>
              <option value="public">Публичный — в каталоге</option>
            </select>
            <label class="flex items-center gap-2 text-sm">
              <input v-model="draft.nsfw" type="checkbox" /> NSFW-контент (18+)
            </label>
          </div>
        </div>

        <div class="mt-5 flex justify-between">
          <button class="btn-ghost" :disabled="step === 1" @click="step--"><ChevronLeft class="h-4 w-4" /> Назад</button>
          <button class="btn-primary" data-tour="wizard-submit" :disabled="saving || (step === 3 && tokenZone === 'over')" @click="goNext">
            {{ step === 3 ? (saving ? 'Создаём…' : 'Создать мир и начать чат') : 'Далее' }}<ChevronRight v-if="step < 3" class="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>
  </AppShell>
</template>
