<script setup lang="ts">
import { ChevronLeft, ChevronRight, WandSparkles } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import TagInput from '@/components/TagInput.vue';
import InfoHint from '@/components/InfoHint.vue';
import MediaUploader from '@/components/MediaUploader.vue';
import UiSelect from '@/components/UiSelect.vue';
import WorldPromptPreview from '@/components/WorldPromptPreview.vue';
import { useWorldsStore } from '@/stores/worlds';
import { useChatStore } from '@/stores/chat';
import { useUiStore } from '@/stores/ui';
import { api, apiErrorMessage } from '@/api/client';
import { GENRE_OPTIONS, TAG_SUGGESTIONS, TONE_OPTIONS, VISIBILITY_OPTIONS } from '@/lib/worldOptions';
import type { WorldGenre } from '@/api/types';

const worlds = useWorldsStore();
const chat = useChatStore();
const ui = useUiStore();
const router = useRouter();
const route = useRoute();

function stepFromQuery(): number {
  const value = Number(route.query.step);
  return value >= 1 && value <= 3 ? value : 1;
}

const step = ref(stepFromQuery());
const generating = ref(false);
const saving = ref(false);
const errors = reactive<{ title?: string; description?: string }>({});

// Туториал ведёт по шагам визарда через query-параметр.
watch(
  () => route.query.step,
  () => {
    step.value = stepFromQuery();
  },
);

const draft = reactive({
  title: '',
  tagline: '',
  genre: 'fantasy' as WorldGenre,
  tags: [] as string[],
  tone: 'epic',
  description: '',
  rules: '',
  visibility: 'private' as 'private' | 'public' | 'unlisted',
  nsfw: false,
  personaName: '',
  personaTagline: '',
  personaPersonality: '',
  personaStyle: '',
  personaPitch: '',
  greeting1: '',
  greeting2: '',
  coverUrl: '',
  location1: '',
  location2: '',
  location1Description: '',
  location2Description: '',
  loreTitle: '',
  loreContent: '',
  loreKeywords: '',
});

const genreLabel = computed(() => GENRE_OPTIONS.find((item) => item.value === draft.genre)?.label ?? draft.genre);
const toneLabel = computed(() => TONE_OPTIONS.find((item) => item.value === draft.tone)?.label ?? draft.tone);
const descriptionLength = computed(() => draft.description.trim().length);

const definitionDraft = computed(() =>
  ['Ты — '.concat(draft.personaName, '.'), draft.personaPersonality, `Манера речи: ${draft.personaStyle}`, draft.personaPitch].join('\n\n'),
);
const definitionTokens = computed(() => Math.ceil(definitionDraft.value.length / 4));
const tokenZone = computed(() => (definitionTokens.value > 1500 ? 'over' : definitionTokens.value >= 1000 ? 'warn' : 'ok'));

function validateStep(current: number): boolean {
  errors.title = undefined;
  errors.description = undefined;

  if (current === 1) {
    const title = draft.title.trim();
    if (title.length < 3) {
      errors.title = 'Название — минимум 3 символа.';
    } else if (title.length > 150) {
      errors.title = 'Название — не более 150 символов.';
    }
  }

  if (current === 2) {
    if (descriptionLength.value < 10) {
      errors.description = 'Описание мира — минимум 10 символов.';
    } else if (descriptionLength.value > 5000) {
      errors.description = 'Описание мира — не более 5000 символов.';
    }
  }

  const firstError = errors.title ?? errors.description;
  if (firstError) {
    ui.toast(firstError, 'error');
    return false;
  }
  return true;
}

function goNext(): void {
  if (!validateStep(step.value)) return;
  if (step.value === 3) {
    void finish();
    return;
  }
  step.value++;
}

function goBack(): void {
  if (step.value > 1) step.value--;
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
    errors.description = undefined;
    ui.toast('Лор сгенерирован — отредактируйте под себя.', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    generating.value = false;
  }
}

const generatingField = ref<string | null>(null);

async function generateField(field: 'rules' | 'personality' | 'pitch' | 'greetings' | 'locations' | 'lore'): Promise<void> {
  if (draft.title.trim().length < 2) {
    ui.toast('Сначала введите название мира (минимум 2 символа).', 'error');
    return;
  }
  generatingField.value = field;
  try {
    const contextMap: Record<string, string> = {
      rules: draft.description,
      personality: `${draft.personaName} ${draft.personaTagline}`,
      pitch: `${draft.personaName} ${draft.personaPersonality}`,
      greetings: `${draft.personaName} ${draft.personaPersonality}`,
      locations: draft.description,
      lore: draft.description,
    };
    const { data } = await api.post<{ data: { text: string } }>('/ai/world-idea', {
      title: draft.title.trim(),
      genre: draft.genre,
      tone: draft.tone,
      field,
      context: contextMap[field] || null,
    });
    const text = data.data.text;
    if (field === 'rules') draft.rules = text;
    else if (field === 'personality') draft.personaPersonality = text;
    else if (field === 'pitch') draft.personaPitch = text;
    else if (field === 'greetings') {
      const parts = text.split(/\n+/).filter(Boolean);
      if (parts[0]) draft.greeting1 = parts[0].trim();
      if (parts[1]) draft.greeting2 = parts[1].trim();
      if (!parts[1]) draft.greeting1 = text;
    } else if (field === 'locations') {
      const lines = text.split(/\n+/).map((l) => l.replace(/^[-*\d.)\s]+/, '').trim()).filter(Boolean);
      if (lines[0]) {
        const [name, ...rest] = lines[0].split(/—|-/);
        draft.location1 = (name ?? lines[0]).trim().slice(0, 120);
        if (rest.length) draft.location1Description = rest.join('—').trim();
      }
      if (lines[1]) {
        const [name, ...rest] = lines[1].split(/—|-/);
        draft.location2 = (name ?? lines[1]).trim().slice(0, 120);
        if (rest.length) draft.location2Description = rest.join('—').trim();
      }
    } else if (field === 'lore') {
      draft.loreContent = text;
      if (!draft.loreTitle) draft.loreTitle = 'Заметки мира';
    }
    ui.toast('Сгенерировано — отредактируйте под себя.', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    generatingField.value = null;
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
      title: draft.title.trim(),
      tagline: draft.tagline.trim(),
      genre: draft.genre,
      tags: draft.tags,
      tone: draft.tone,
      description: draft.description.trim(),
      rules: draft.rules.trim() || null,
      visibility: draft.visibility,
      nsfw: draft.nsfw,
      cover_image_url: draft.coverUrl.trim() || null,
    });

    const personaName = draft.personaName.trim() || 'Безымянный';
    const persona = await worlds.createPersona(world.id, {
      name: personaName,
      tagline: draft.personaTagline.trim() || null,
      personality: draft.personaPersonality.trim() || 'Характер не задан.',
      speaking_style: draft.personaStyle.trim() || null,
      description: draft.personaPitch.trim() || null,
      greetings: [draft.greeting1.trim(), draft.greeting2.trim()].filter((g) => g.length > 0),
    });

    if (draft.location1.trim()) {
      await worlds.createLocation(world.id, {
        name: draft.location1.trim(),
        description: draft.location1Description.trim() || 'Описание появится позже.',
        is_start: true,
      });
    }
    if (draft.location2.trim()) {
      await worlds.createLocation(world.id, {
        name: draft.location2.trim(),
        description: draft.location2Description.trim() || 'Описание появится позже.',
        entry_condition: 'Показывать, когда герой туда попадёт.',
      });
    }
    if (draft.loreContent.trim()) {
      await worlds.createLore(world.id, {
        title: draft.loreTitle.trim() || 'Заметки мира',
        content: draft.loreContent.trim(),
        keywords: draft.loreKeywords.split(',').map((k) => k.trim()).filter(Boolean),
        always_on: true,
      });
    }

    const created = await chat.createChat({ world_id: world.id, persona_id: persona.id });
    await router.push({ name: 'chat', params: { id: created.id } });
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

        <div v-if="step === 1" data-tour="wizard-basics" class="card space-y-4 p-4">
          <label class="block text-sm">Название
            <InfoHint text="Короткое имя мира — видно в каталоге и сайдбаре." class="ml-1" />
            <input v-model="draft.title" class="input mt-1" :class="{ 'border-rose-500/60': errors.title }" maxlength="150" placeholder="Неоновый Эдо" />
            <span v-if="errors.title" class="mt-1 block text-xs text-rose-400">{{ errors.title }}</span>
          </label>
          <label class="block text-sm">Слоган
            <InfoHint text="Одна цепляющая фраза-хук, до 120 символов." class="ml-1" />
            <input v-model="draft.tagline" class="input mt-1" maxlength="120" placeholder="Хук-билборд до 120 символов" />
          </label>
          <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm">Жанр
              <InfoHint text="Жанр задаёт тон мира и подсказки для генерации лора." class="ml-1" />
              <UiSelect v-model="draft.genre" class="mt-1" :options="GENRE_OPTIONS" aria-label="Жанр" />
            </label>
            <label class="block text-sm">Тон
              <InfoHint text="Настроение повествования: от эпичного до уютного." class="ml-1" />
              <UiSelect v-model="draft.tone" class="mt-1" :options="TONE_OPTIONS" aria-label="Тон" />
            </label>
          </div>
          <div class="block text-sm">
            <span class="flex items-center gap-1.5">Теги <InfoHint text="Ключевые слова для поиска. До 10, только строчная латиница и дефис." /></span>
            <TagInput v-model="draft.tags" class="mt-1" :suggestions="TAG_SUGGESTIONS" />
          </div>
          <div class="block text-sm">
            <span class="flex items-center gap-1.5">Обложка <InfoHint text="Картинка мира — видна в каталоге и на странице мира." /></span>
            <MediaUploader v-model="draft.coverUrl" upload-url="/media" kind="cover" label="Загрузить обложку" class="mt-1" />
          </div>
        </div>

        <div v-else-if="step === 2" data-tour="wizard-lore" class="card space-y-4 p-4">
          <label class="block text-sm">
            <span class="flex items-center gap-1.5">Описание мира <InfoHint text="Что это за мир, его атмосфера и завязка. Уходит в системный промпт." /></span>
            <textarea
              v-model="draft.description"
              class="input mt-1 min-h-32"
              :class="{ 'border-rose-500/60': errors.description }"
              placeholder="Город, где таверна у канала прячет древний сервер…"
            />
            <span class="mt-1 flex items-center justify-between text-xs">
              <span v-if="errors.description" class="text-rose-400">{{ errors.description }}</span>
              <span v-else class="text-muted">Минимум 10 символов</span>
              <span :class="descriptionLength > 5000 ? 'text-rose-400' : 'text-muted'">{{ descriptionLength }} / 5000</span>
            </span>
          </label>
          <button class="btn-ghost" :disabled="generating || draft.title.length < 2" @click="generateLore">
            <WandSparkles class="h-4 w-4" :class="{ 'animate-pulse-soft': generating }" />
            {{ generating ? 'Генерируем…' : 'Сгенерировать лор с ИИ' }}
          </button>
          <label class="block text-sm">
            <span class="flex items-center gap-1.5">Правила мира <InfoHint text="Что в мире возможно, а что запрещено. Например: «магия требует слов»." /></span>
            <textarea v-model="draft.rules" class="input mt-1 min-h-20" placeholder="Магия требует слов. Без лишней жестокости." />
          </label>
          <button class="btn-ghost" :disabled="generatingField === 'rules'" @click="generateField('rules')">
            <WandSparkles class="h-4 w-4" :class="{ 'animate-pulse-soft': generatingField === 'rules' }" />
            {{ generatingField === 'rules' ? 'Генерируем…' : 'Сгенерировать правила' }}
          </button>
          <WorldPromptPreview
            :title="draft.title"
            :tagline="draft.tagline"
            :genre-label="genreLabel"
            :tone-label="toneLabel"
            :description="draft.description"
            :rules="draft.rules"
          />
        </div>

        <div v-else data-tour="wizard-persona" class="space-y-4">
          <div class="card space-y-4 p-4">
            <h3 class="font-semibold">Персона</h3>
            <div class="grid gap-3 sm:grid-cols-2">
              <label class="block text-sm">
                <span class="flex items-center gap-1.5">Имя <InfoHint text="Как зовут персонажа — так к нему будут обращаться в чате." /></span>
                <input v-model="draft.personaName" class="input mt-1" maxlength="100" />
              </label>
              <label class="block text-sm">
                <span class="flex items-center gap-1.5">Слоган <InfoHint text="Одна фраза, описывающая персонажа." /></span>
                <input v-model="draft.personaTagline" class="input mt-1" maxlength="80" />
              </label>
            </div>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Характер <InfoHint text="Конкретные черты с глаголами: что персонаж делает, а не просто «добрый»." /></span>
              <textarea v-model="draft.personaPersonality" class="input mt-1 min-h-20" placeholder="Говорит негромко, замечает детали…" />
            </label>
            <div class="flex flex-wrap gap-2">
              <button class="btn-ghost text-xs" :disabled="generatingField === 'personality'" @click="generateField('personality')">
                <WandSparkles class="h-3.5 w-3.5" /> {{ generatingField === 'personality' ? 'Генерируем…' : 'Характер' }}
              </button>
              <button class="btn-ghost text-xs" :disabled="generatingField === 'pitch'" @click="generateField('pitch')">
                <WandSparkles class="h-3.5 w-3.5" /> {{ generatingField === 'pitch' ? 'Генерируем…' : 'Питч' }}
              </button>
              <button class="btn-ghost text-xs" :disabled="generatingField === 'greetings'" @click="generateField('greetings')">
                <WandSparkles class="h-3.5 w-3.5" /> {{ generatingField === 'greetings' ? 'Генерируем…' : 'Приветствия' }}
              </button>
            </div>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Манера речи <InfoHint text="Как персонаж говорит: длина фраз, тон, любимые словечки." /></span>
              <input v-model="draft.personaStyle" class="input mt-1" maxlength="255" />
            </label>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Питч от первого лица <InfoHint text="Первая реплика-самопрезентация персонажа, до 500 символов." /></span>
              <textarea v-model="draft.personaPitch" class="input mt-1 min-h-20" maxlength="500" />
            </label>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Приветствие 1 <InfoHint text="Стартовая сцена диалога. {{user}} подставит имя игрока." /></span>
              <input v-model="draft.greeting1" class="input mt-1" maxlength="4096" />
            </label>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Приветствие 2 <InfoHint text="Альтернативная стартовая сцена — покажется случайно." /></span>
              <input v-model="draft.greeting2" class="input mt-1" maxlength="4096" />
            </label>
          </div>

          <div class="card space-y-4 p-4">
            <h3 class="font-semibold">Локации</h3>
            <button class="btn-ghost text-xs" :disabled="generatingField === 'locations'" @click="generateField('locations')">
              <WandSparkles class="h-3.5 w-3.5" /> {{ generatingField === 'locations' ? 'Генерируем…' : 'Сгенерировать локации' }}
            </button>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Стартовая локация <InfoHint text="Где начинается история — герой появится здесь." /></span>
              <input v-model="draft.location1" class="input mt-1" placeholder="Таверна у канала" />
              <textarea v-model="draft.location1Description" class="input mt-1 min-h-16" placeholder="2–4 предложения: свет, запахи, звуки…" />
            </label>
            <label class="block text-sm">
              <span class="flex items-center gap-1.5">Вторая локация <InfoHint text="Дополнительная сцена, куда может переместиться герой." /></span>
              <input v-model="draft.location2" class="input mt-1" placeholder="Тёмный лес" />
              <textarea v-model="draft.location2Description" class="input mt-1 min-h-16" placeholder="Атмосфера места…" />
            </label>
          </div>

          <div class="card space-y-4 p-4">
            <h3 class="font-semibold">Факт мира (лор)</h3>
            <button class="btn-ghost text-xs" :disabled="generatingField === 'lore'" @click="generateField('lore')">
              <WandSparkles class="h-3.5 w-3.5" /> {{ generatingField === 'lore' ? 'Генерируем…' : 'Сгенерировать факт' }}
            </button>
            <label class="block text-sm">Заголовок
              <input v-model="draft.loreTitle" class="input mt-1" placeholder="Законы мира" />
            </label>
            <label class="block text-sm">Содержание
              <textarea v-model="draft.loreContent" class="input mt-1 min-h-16" placeholder="Магия требует произнесённых слов…" />
            </label>
            <label class="block text-sm">Ключевые слова (через запятую)
              <input v-model="draft.loreKeywords" class="input mt-1" placeholder="магия, закон" />
            </label>
          </div>

          <div class="card space-y-4 p-4">
            <h3 class="flex items-center gap-1.5">Видимость <InfoHint text="Кто увидит мир: только вы, по ссылке или все в каталоге." /></h3>
            <UiSelect v-model="draft.visibility" :options="VISIBILITY_OPTIONS" aria-label="Видимость" />
            <label class="flex items-center gap-2 text-sm">
              <input v-model="draft.nsfw" type="checkbox" /> NSFW-контент (18+)
              <InfoHint text="Помечает мир как 18+. Потребуется возрастное подтверждение в профиле." />
            </label>
          </div>

          <WorldPromptPreview
            :title="draft.title"
            :tagline="draft.tagline"
            :genre-label="genreLabel"
            :tone-label="toneLabel"
            :description="draft.description"
            :rules="draft.rules"
            :persona-definition="definitionDraft"
            :tokens="definitionTokens"
          />
        </div>

        <div class="mt-5 flex justify-between">
          <button class="btn-ghost" :disabled="step === 1" @click="goBack"><ChevronLeft class="h-4 w-4" /> Назад</button>
          <button class="btn-primary" data-tour="wizard-submit" :disabled="saving || (step === 3 && tokenZone === 'over')" @click="goNext">
            {{ step === 3 ? (saving ? 'Создаём…' : 'Создать мир и начать чат') : 'Далее' }}<ChevronRight v-if="step < 3" class="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>
  </AppShell>
</template>
