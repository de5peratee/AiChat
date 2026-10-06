<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import {
  Check,
  Compass,
  Cpu,
  KeyRound,
  Mic,
  Moon,
  Palette,
  Play,
  Sparkles,
  Sun,
  UserRound,
  Users,
  Wand2,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from '@/components/AppShell.vue';
import EmptyState from '@/components/EmptyState.vue';
import InfoHint from '@/components/InfoHint.vue';
import { useAuthStore } from '@/stores/auth';
import { useChatStore } from '@/stores/chat';
import { useUiStore, PALETTES, type ChatStyle } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import { modelHint, modelLabel } from '@/lib/modelCatalog';

const auth = useAuthStore();
const chat = useChatStore();
const ui = useUiStore();
const route = useRoute();
const router = useRouter();

type SectionId = 'profile' | 'plan' | 'model' | 'appearance' | 'voice' | 'personas' | 'prompts' | 'tutorial' | 'account';

const sections: Array<{ id: SectionId; label: string; hint: string; icon: unknown }> = [
  { id: 'profile', label: 'Профиль', hint: 'Имя и аватар', icon: UserRound },
  { id: 'plan', label: 'Тариф', hint: 'Free и Pro', icon: Sparkles },
  { id: 'model', label: 'Модель', hint: 'Модель по умолчанию', icon: Cpu },
  { id: 'appearance', label: 'Оформление', hint: 'Тема, палитра, стиль чата', icon: Palette },
  { id: 'voice', label: 'Микрофон', hint: 'Голосовой ввод', icon: Mic },
  { id: 'personas', label: 'Персоны', hint: 'Кем вы играете', icon: Users },
  { id: 'prompts', label: 'Промпты', hint: 'Конструктор и BYOK', icon: Wand2 },
  { id: 'tutorial', label: 'Туториал', hint: 'Экскурсия по интерфейсу', icon: Compass },
  { id: 'account', label: 'Аккаунт', hint: '18+ и выход', icon: KeyRound },
];

const chatStyles: Array<{ id: ChatStyle; label: string }> = [
  { id: 'classic', label: 'Классика' },
  { id: 'glass', label: 'Стекло' },
  { id: 'minimal', label: 'Минимал' },
];

const voiceLangs = [
  { value: 'ru-RU', label: 'Русский' },
  { value: 'en-US', label: 'English (US)' },
  { value: 'de-DE', label: 'Deutsch' },
  { value: 'fr-FR', label: 'Français' },
  { value: 'es-ES', label: 'Español' },
  { value: 'uk-UA', label: 'Українська' },
];

const voiceDevices = ref<Array<{ value: string; label: string }>>([]);

async function loadVoiceDevices(): Promise<void> {
  try {
    const devices = (await navigator.mediaDevices?.enumerateDevices?.()) ?? [];
    voiceDevices.value = devices
      .filter((device) => device.kind === 'audioinput')
      .map((device, index) => ({ value: device.deviceId, label: device.label || `Микрофон ${index + 1}` }));
  } catch {
    voiceDevices.value = [];
  }
}

async function requestMicAccess(): Promise<void> {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    stream.getTracks().forEach((track) => track.stop());
    await loadVoiceDevices();
    ui.toast('Доступ к микрофону получен', 'success');
  } catch {
    ui.toast('Не удалось получить доступ к микрофону.', 'error');
  }
}

/** Доступные модели (Free — только базовый провайдер). Провайдер не раскрываем. */
const modelOptions = computed(() => {
  const providers = auth.isPro ? chat.providers : chat.providers.filter((provider) => provider.is_default);
  const seen = new Set<string>();
  return providers.flatMap((provider) =>
    provider.models
      .filter((model) => !seen.has(model) && (seen.add(model), true))
      .map((model) => ({ value: model, label: modelLabel(model), hint: modelHint(model) })),
  );
});

const selectedModel = ref(ui.defaultModel || '');

watch(modelOptions, (options) => {
  if (!selectedModel.value && options.length) selectedModel.value = options[0].value;
});

function changeModelValue(value: string): void {
  selectedModel.value = value;
  ui.setDefaultModel(value);
}

function tabFromQuery(): SectionId {
  const value = String(route.query.tab ?? '');
  return sections.some((section) => section.id === value) ? (value as SectionId) : 'profile';
}

const active = ref<SectionId>(tabFromQuery());

// Туториал открывает нужный раздел через ?tab=...
watch(
  () => route.query.tab,
  () => {
    active.value = tabFromQuery();
  },
);

function selectSection(id: SectionId): void {
  active.value = id;
  if (route.query.tab !== id) {
    void router.replace({ query: { ...route.query, tab: id } });
  }
}
const name = ref(auth.user?.name ?? '');
const newPersonaName = ref('');
const newPersonaDetails = ref('');
const saving = ref(false);

const planSummary = computed(() => {
  const entitlements = auth.entitlements;
  return [
    { label: 'Сообщений в день', value: auth.isPro ? 'без ограничений' : `${entitlements?.daily_messages ?? 10}` },
    { label: 'Миров', value: auth.isPro ? 'без ограничений' : `${entitlements?.worlds ?? 3}` },
    { label: 'Окно контекста', value: `${entitlements?.recent_context ?? (auth.isPro ? 15 : 8)} сообщений` },
    { label: 'Пины на чат', value: `${entitlements?.pins ?? (auth.isPro ? 30 : 10)}` },
    { label: 'Провайдеры', value: auth.isPro ? 'все доступные' : 'базовый' },
    { label: 'Кастомные промпты', value: auth.isPro ? 'доступны' : '—' },
  ];
});

onMounted(() => { void auth.loadPersonas(); void auth.loadEntitlements(); void chat.loadProviders(); void loadVoiceDevices(); });

async function saveProfile(): Promise<void> {
  const trimmed = name.value.trim();
  if (trimmed.length < 2) {
    ui.toast('Имя — минимум 2 символа.', 'error');
    return;
  }
  saving.value = true;
  try {
    await auth.updateProfile({ name: trimmed });
    ui.toast('Профиль обновлён', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    saving.value = false;
  }
}

async function addPersona(): Promise<void> {
  if (newPersonaName.value.trim().length < 2 || newPersonaDetails.value.trim().length < 2) {
    ui.toast('Имя и описание персоны — минимум 2 символа.', 'error');
    return;
  }
  try {
    await auth.createPersona(newPersonaName.value.trim(), newPersonaDetails.value.trim());
    newPersonaName.value = '';
    newPersonaDetails.value = '';
    ui.toast('Персона добавлена.', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <h1 class="truncate text-sm font-semibold">Настройки</h1>
    </template>

    <div class="h-full overflow-y-auto">
      <div class="mx-auto max-w-4xl px-4 py-5">
        <header class="mb-5">
          <h1 class="text-lg font-semibold">Настройки</h1>
          <p class="mt-1 text-sm text-muted">Выберите раздел слева — блок откроется без длинной прокрутки.</p>
        </header>

        <div class="flex flex-col gap-5 lg:flex-row">
          <nav class="shrink-0 lg:w-60" aria-label="Разделы настроек">
            <div class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0">
              <button
                v-for="section in sections"
                :key="section.id"
                type="button"
                class="flex shrink-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm transition lg:w-full"
                :class="active === section.id ? 'bg-accent/10 font-medium text-accent ring-1 ring-accent/30' : 'text-muted hover:bg-edge/40 hover:text-ink'"
                :aria-current="active === section.id ? 'true' : undefined"
                @click="selectSection(section.id)"
              >
                <component :is="section.icon" class="h-4 w-4 shrink-0" />
                <span class="flex min-w-0 flex-col">
                  <span class="truncate">{{ section.label }}</span>
                  <span class="hidden truncate text-xs font-normal text-muted lg:block">{{ section.hint }}</span>
                </span>
              </button>
            </div>
          </nav>

          <div class="min-w-0 flex-1">
            <!-- Профиль -->
            <section v-if="active === 'profile'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><UserRound class="h-4 w-4 text-accent" /> Профиль</h2>
              <p class="mt-1 text-sm text-muted">Имя видно в сайдбаре и профиле. Аватар — ссылка на изображение.</p>
              <label class="mt-4 block text-sm">
                <span class="flex items-center gap-1.5">Имя <InfoHint text="Отображается в сайдбаре, профиле и подставляется как {{user}}." /></span>
                <input v-model="name" class="input mt-1" minlength="2" />
              </label>
              <div class="mt-4 flex flex-wrap gap-2">
                <button class="btn-primary" :disabled="saving" @click="saveProfile">{{ saving ? 'Сохраняем…' : 'Сохранить' }}</button>
                <RouterLink :to="{ name: 'profile' }" class="btn-ghost">Открыть профиль</RouterLink>
              </div>
            </section>

            <!-- Тариф -->
            <section v-else-if="active === 'plan'" class="card animate-fade-up overflow-hidden p-0">
              <div class="flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-accent/15 via-accent-2/10 to-transparent p-5">
                <div>
                  <h2 class="flex items-center gap-2 font-semibold"><Sparkles class="h-4 w-4 text-accent" /> Ваш тариф</h2>
                  <p class="mt-1 text-sm text-muted">
                    Сейчас активен <span class="chip">{{ auth.isPro ? 'Pro' : 'Free' }}</span>. Лимиты применяются автоматически.
                  </p>
                </div>
                <RouterLink to="/pro" class="btn-primary">{{ auth.isPro ? 'Возможности Pro' : 'Улучшить до Pro' }}</RouterLink>
              </div>
              <dl class="grid gap-x-6 gap-y-1 p-5 text-sm sm:grid-cols-2">
                <div v-for="row in planSummary" :key="row.label" class="flex items-center justify-between gap-2 border-b border-edge/50 py-2">
                  <dt class="text-muted">{{ row.label }}</dt>
                  <dd class="font-medium">{{ row.value }}</dd>
                </div>
              </dl>
            </section>

            <!-- Модель -->
            <section v-else-if="active === 'model'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><Cpu class="h-4 w-4 text-accent" /> Модель ИИ</h2>
              <p class="mt-1 text-sm text-muted">
                Модель по умолчанию для новых чатов.
              </p>
              <label class="mt-4 block text-sm">
                <span class="flex items-center gap-1.5">Модель <InfoHint text="Только модели доступных провайдеров." /></span>
                <UiSelect :model-value="selectedModel" class="mt-1" :options="modelOptions.length ? modelOptions : [{ value: '', label: 'Нет доступных моделей' }]" aria-label="Модель по умолчанию" @update:model-value="changeModelValue" />
              </label>
              <p v-if="!auth.isPro" class="mt-3 text-xs text-muted">На Free доступна базовая модель; на Pro — все включённые провайдеры.</p>
            </section>

            <!-- Оформление -->
            <section v-else-if="active === 'appearance'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><Palette class="h-4 w-4 text-accent" /> Оформление</h2>
              <p class="mt-1 text-sm text-muted">Тема и цветовая палитра сохраняются в этом браузере.</p>

              <p class="mt-4 text-sm font-medium">Тема</p>
              <div class="mt-2 flex gap-2">
                <button :class="ui.theme === 'light' ? 'btn-primary' : 'btn-ghost'" :aria-pressed="ui.theme === 'light'" @click="ui.setTheme('light')">
                  <Sun class="h-4 w-4" /> Светлая
                </button>
                <button :class="ui.theme === 'dark' ? 'btn-primary' : 'btn-ghost'" :aria-pressed="ui.theme === 'dark'" @click="ui.setTheme('dark')">
                  <Moon class="h-4 w-4" /> Тёмная
                </button>
              </div>

              <p class="mt-5 text-sm font-medium">Палитра</p>
              <div data-tour="palette" class="mt-2 flex flex-wrap items-center gap-2.5">
                <button
                  v-for="option in PALETTES"
                  :key="option.id"
                  type="button"
                  class="h-9 w-9 rounded-full border border-edge/70 transition hover:scale-105"
                  :class="ui.palette === option.id ? 'ring-2 ring-accent ring-offset-2 ring-offset-canvas' : ''"
                  :style="{ background: `linear-gradient(135deg, ${option.accent}, ${option.accent2})` }"
                  :title="option.label"
                  :aria-label="`Палитра: ${option.label}`"
                  :aria-pressed="ui.palette === option.id"
                  @click="ui.setPalette(option.id)"
                />
              </div>

              <p class="mt-5 text-sm font-medium">Стиль чата</p>
              <p class="mt-1 text-xs text-muted">Как выглядят реплики в диалоге.</p>
              <div class="mt-2 flex flex-wrap gap-2">
                <button
                  v-for="style in chatStyles"
                  :key="style.id"
                  :class="ui.chatStyle === style.id ? 'btn-primary' : 'btn-ghost'"
                  :aria-pressed="ui.chatStyle === style.id"
                  @click="ui.setChatStyle(style.id)"
                >
                  {{ style.label }}
                </button>
              </div>

              <div class="relative isolate mt-3 overflow-hidden rounded-2xl border border-edge bg-canvas/60 p-4" :data-chat-style="ui.chatStyle">
                <div class="chat-glow" aria-hidden="true" />
                <div class="relative flex flex-col gap-2">
                  <div class="flex justify-end">
                    <div class="msg-bubble msg-bubble--user max-w-[80%]">Иду в тёмный лес</div>
                  </div>
                  <div class="flex items-end gap-2">
                    <span class="msg-avatar">Р</span>
                    <div class="msg-bubble msg-bubble--assistant max-w-[80%]">
                      Ветви смыкаются за спиной, <strong>воздух</strong> пахнет хвоей.
                    </div>
                  </div>
                </div>
              </div>
              <p class="mt-2 text-xs text-muted">Так будут выглядеть реплики в диалоге.</p>
            </section>

            <!-- Микрофон -->
            <section v-else-if="active === 'voice'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><Mic class="h-4 w-4 text-accent" /> Микрофон</h2>
              <p class="mt-1 text-sm text-muted">Настройки голосового ввода. Сохраняются в этом браузере.</p>

              <label class="mt-4 block text-sm">
                <span class="flex items-center gap-1.5">Язык распознавания <InfoHint text="Поддерживается в Chrome и Edge." /></span>
                <UiSelect
                  class="mt-1"
                  :model-value="ui.voice.lang"
                  :options="voiceLangs"
                  aria-label="Язык распознавания"
                  @update:model-value="ui.setVoiceSettings({ lang: $event })"
                />
              </label>

              <label class="mt-4 block text-sm">
                <span class="flex items-center gap-1.5">Устройство ввода <InfoHint text="Список появится после разрешения доступа к микрофону." /></span>
                <UiSelect
                  class="mt-1"
                  :model-value="ui.voice.deviceId"
                  :options="[{ value: '', label: 'По умолчанию' }, ...voiceDevices]"
                  aria-label="Устройство ввода"
                  @update:model-value="ui.setVoiceSettings({ deviceId: $event })"
                />
              </label>

              <label class="mt-4 flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  :checked="ui.voice.autoStop"
                  @change="ui.setVoiceSettings({ autoStop: ($event.target as HTMLInputElement).checked })"
                />
                Авто-стоп по тишине (~2.5 с)
              </label>

              <button class="btn-ghost mt-4" @click="requestMicAccess">Разрешить доступ и обновить список</button>
              <p v-if="!auth.can('voice')" class="mt-3 text-xs text-amber-400">Голосовой ввод доступен на тарифе Pro.</p>
            </section>

            <!-- Персоны -->
            <section v-else-if="active === 'personas'" class="card animate-fade-up p-5" data-tour="personas">
              <h2 class="font-semibold">Мои персоны ({{ auth.personas.length }})</h2>
              <p class="mt-1 text-sm text-muted">Кем вы являетесь в чатах: имя, вайб, бэкстори. Default-персона подставляется в новые чаты.</p>

              <ul class="mt-4 space-y-2">
                <li v-for="persona in auth.personas" :key="persona.id" class="flex items-start gap-3 rounded-xl border border-edge p-3">
                  <div class="min-w-0 flex-1">
                    <p class="font-medium">
                      {{ persona.name }}
                      <span v-if="persona.is_default" class="chip ml-1">default</span>
                    </p>
                    <p class="text-sm text-muted">{{ persona.details }}</p>
                  </div>
                  <button v-if="!persona.is_default" class="text-xs text-accent" @click="auth.makeDefaultPersona(persona.id)">Сделать default</button>
                  <button class="text-muted hover:text-rose-400" aria-label="Удалить персону" @click="auth.deletePersona(persona.id)">×</button>
                </li>
                <li v-if="!auth.personas.length" class="text-sm text-muted">Пока нет персон — добавьте первую ниже.</li>
              </ul>

              <div class="mt-4 space-y-2 rounded-xl border border-dashed border-edge p-3">
                <label class="block text-sm">
                  <span class="flex items-center gap-1.5">Имя персоны <InfoHint text="Кем вы являетесь в чатах. Подставляется как {{user}}." /></span>
                  <input v-model="newPersonaName" class="input mt-1" maxlength="100" placeholder="Например: Странник" aria-label="Имя персоны" />
                </label>
                <label class="block text-sm">
                  <span class="flex items-center gap-1.5">Описание <InfoHint text="Характер, стиль и бэкстори вашего героя." /></span>
                  <textarea v-model="newPersonaDetails" class="input mt-1 min-h-16" maxlength="2000" placeholder="Кто вы: характер, стиль, бэкстори" aria-label="Описание персоны" />
                </label>
                <button class="btn-primary" @click="addPersona">Добавить персону</button>
              </div>
            </section>

            <!-- Промпты -->
            <section v-else-if="active === 'prompts'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><Wand2 class="h-4 w-4 text-accent" /> Конструктор промптов</h2>
              <p class="mt-1 text-sm text-muted">Соберите свой системный промпт с плейсхолдерами и примерами — и выберите его в чате.</p>
              <RouterLink :to="{ name: 'prompts' }" class="btn-primary mt-4">Открыть конструктор</RouterLink>
              <div class="mt-5 border-t border-edge/60 pt-4">
                <EmptyState
                  title="BYOK — скоро"
                  description="Свой API-ключ (v2) появится здесь: подключите OpenAI-совместимый провайдер и платите только за использование."
                  :icon="KeyRound"
                />
              </div>
            </section>

            <!-- Туториал -->
            <section v-else-if="active === 'tutorial'" class="card animate-fade-up p-5">
              <h2 class="flex items-center gap-2 font-semibold"><Compass class="h-4 w-4 text-accent" /> Туториал</h2>
              <p class="mt-1 text-sm text-muted">Короткая экскурсия с подсветкой: чаты, миры, создание мира, тема, профиль и настройки.</p>
              <button class="btn-primary mt-4" data-tour="tour" @click="ui.startTour()"><Play class="h-4 w-4" /> Запустить туториал</button>
            </section>

            <!-- Аккаунт -->
            <section v-else class="card animate-fade-up p-5">
              <h2 class="font-semibold">Аккаунт</h2>
              <p class="mt-1 text-sm text-muted">Возрастное подтверждение нужно для NSFW-миров.</p>
              <button v-if="!auth.user?.age_confirmed" class="btn-ghost mt-4" @click="auth.confirmAge(); ui.toast('Возраст подтверждён', 'success')">
                Мне 18+ — включить NSFW-миры
              </button>
              <p v-else class="mt-3 inline-flex items-center gap-1 text-sm text-emerald-500"><Check class="h-4 w-4" /> Возраст подтверждён</p>
              <div class="mt-5 border-t border-edge/60 pt-4">
                <button class="btn-ghost border-rose-500/40 text-rose-400" @click="auth.logout()">Выйти из аккаунта</button>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>
  </AppShell>
</template>
