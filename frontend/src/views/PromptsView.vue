<script setup lang="ts">
import UiSelect from '@/components/UiSelect.vue';
import { computed, onMounted, ref } from 'vue';
import { Copy, Info, Lock, Plus, ScrollText, Trash2, Wand2 } from 'lucide-vue-next';
import AppShell from '@/components/AppShell.vue';
import DrawerPanel from '@/components/DrawerPanel.vue';
import EmptyState from '@/components/EmptyState.vue';
import InfoHint from '@/components/InfoHint.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import { useAuthStore } from '@/stores/auth';
import { useChatStore } from '@/stores/chat';
import { useWorldsStore } from '@/stores/worlds';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import type { PromptTemplate } from '@/api/types';

const auth = useAuthStore();
const chat = useChatStore();
const worlds = useWorldsStore();
const ui = useUiStore();

const PLACEHOLDERS: Array<{ token: string; hint: string }> = [
  { token: '{{world_lore}}', hint: 'Описание и правила выбранного мира' },
  { token: '{{persona}}', hint: 'Персона, с которой идёт диалог' },
  { token: '{{location}}', hint: 'Текущая локация сцены' },
  { token: '{{history_summary}}', hint: 'Краткое саммари прошлых событий' },
  { token: '{{recent_history}}', hint: 'Последние сообщения диалога' },
];

const editorOpen = ref(false);
const editingId = ref<number | null>(null);
const saving = ref(false);
const bodyRef = ref<HTMLTextAreaElement | null>(null);

const draft = ref({
  name: '',
  system_prompt_body: '',
  temperature: 0.8,
  top_p: 1,
  max_tokens: 1024,
  model: 'gpt-4o-mini',
  few_shot_examples: [] as Array<{ role: string; content: string }>,
});

const previewOpen = ref(false);
const previewTarget = ref<PromptTemplate | null>(null);
const previewWorldId = ref<number | null>(null);

const previewWorldOptions = computed(() =>
  worlds.items.map((world) => ({ value: String(world.id), label: world.title })),
);
const previewResult = ref<{ rendered: string; tokens: number; zone: string } | null>(null);
const previewLoading = ref(false);

const canEdit = computed(() => auth.isPro);
const systemTemplates = computed(() => worlds.templates.filter((t) => t.is_system));
const ownTemplates = computed(() => worlds.templates.filter((t) => !t.is_system));

onMounted(() => {
  void worlds.loadTemplates();
  void chat.loadProviders();
  if (!worlds.items.length) void worlds.load();
});

function firstAvailableModel(): string {
  if (ui.defaultModel) return ui.defaultModel;
  for (const provider of chat.providers) {
    if (provider.default_model) return provider.default_model;
    if (provider.models.length) return provider.models[0];
  }
  return 'gpt-4o-mini';
}

function openCreate(): void {
  editingId.value = null;
  draft.value = {
    name: '',
    system_prompt_body: 'Ты — рассказчик в мире «{{world_lore}}». Персона: {{persona}}. Локация: {{location}}.',
    temperature: 0.8,
    top_p: 1,
    max_tokens: 1024,
    model: firstAvailableModel(),
    few_shot_examples: [],
  };
  editorOpen.value = true;
}

function openEdit(template: PromptTemplate): void {
  editingId.value = template.id;
  draft.value = {
    name: template.name,
    system_prompt_body: template.system_prompt_body,
    temperature: template.temperature,
    top_p: template.top_p,
    max_tokens: template.max_tokens,
    model: template.model,
    few_shot_examples: (template.few_shot_examples ?? []).map((pair) => ({ ...pair })),
  };
  editorOpen.value = true;
}

function duplicate(template: PromptTemplate): void {
  if (!canEdit.value) return;
  openEdit({ ...template, id: 0, is_system: false, name: `${template.name} (копия)` });
  editingId.value = null;
}

function insertPlaceholder(placeholder: string): void {
  const el = bodyRef.value;
  if (!el) {
    draft.value.system_prompt_body += placeholder;
    return;
  }
  const start = el.selectionStart ?? draft.value.system_prompt_body.length;
  const end = el.selectionEnd ?? start;
  draft.value.system_prompt_body =
    draft.value.system_prompt_body.slice(0, start) + placeholder + draft.value.system_prompt_body.slice(end);
}

function addExample(): void {
  draft.value.few_shot_examples.push({ role: 'user', content: '' });
  draft.value.few_shot_examples.push({ role: 'assistant', content: '' });
}

function removeExample(index: number): void {
  draft.value.few_shot_examples.splice(index, 2);
}

async function save(): Promise<void> {
  if (!canEdit.value || draft.value.name.trim().length < 3) {
    ui.toast('Название шаблона — минимум 3 символа.', 'error');
    return;
  }
  saving.value = true;
  try {
    const payload = { ...draft.value, name: draft.value.name.trim() };
    if (editingId.value === null) {
      await worlds.createTemplate(payload);
      ui.toast('Шаблон создан', 'success');
    } else {
      await worlds.updateTemplate(editingId.value, payload);
      ui.toast('Шаблон сохранён', 'success');
    }
    editorOpen.value = false;
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    saving.value = false;
  }
}

async function remove(template: PromptTemplate): Promise<void> {
  try {
    await worlds.deleteTemplate(template.id);
    ui.toast('Шаблон удалён', 'success');
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  }
}

function openPreview(template: PromptTemplate): void {
  previewTarget.value = template;
  previewWorldId.value = worlds.items[0]?.id ?? null;
  previewResult.value = null;
  previewOpen.value = true;
}

async function runPreview(): Promise<void> {
  if (!previewTarget.value || !previewWorldId.value) return;
  previewLoading.value = true;
  try {
    previewResult.value = await worlds.previewTemplate(previewTarget.value.id, { world_id: previewWorldId.value });
  } catch (error) {
    ui.toast(apiErrorMessage(error), 'error');
  } finally {
    previewLoading.value = false;
  }
}
</script>

<template>
  <AppShell>
    <template #header>
      <h1 class="truncate text-sm font-semibold">Конструктор промптов</h1>
    </template>

    <div class="mx-auto h-full max-w-3xl space-y-4 overflow-y-auto p-4">
      <div v-if="!canEdit" class="flex items-start gap-2 rounded-xl border border-amber-400/30 bg-amber-500/10 px-3 py-2 text-sm">
        <Lock class="mt-0.5 h-4 w-4 text-amber-400" />
        <span>Создание своих шаблонов доступно на Pro. Системные шаблоны можно смотреть и использовать на любом плане.</span>
      </div>

      <section class="card space-y-2 p-4">
        <h2 class="flex items-center gap-2 font-semibold"><Info class="h-4 w-4 text-accent" /> Как это работает</h2>
        <ol class="list-inside list-decimal space-y-1 text-sm text-muted">
          <li>Шаблон задаёт системный промпт, параметры генерации и примеры диалога.</li>
          <li>В текст промпта вставляются плейсхолдеры — они заменяются данными мира и чата.</li>
          <li>Готовый шаблон выбирается на конкретный чат в его настройках (иконка шестерёнки в строке чата).</li>
        </ol>
      </section>

      <div class="flex items-center justify-between gap-2">
        <p class="text-sm text-muted">Ваши шаблоны и системные пресеты.</p>
        <button class="btn-primary shrink-0" :disabled="!canEdit" @click="openCreate"><Plus class="h-4 w-4" /> Создать</button>
      </div>

      <section class="space-y-2">
        <h2 class="text-xs uppercase tracking-wide text-muted">Мои шаблоны</h2>
        <EmptyState
          v-if="!ownTemplates.length"
          title="Своих шаблонов нет"
          description="Создайте шаблон или дублируйте системный — и подключайте его к чату."
          :icon="Wand2"
        />
        <div v-for="template in ownTemplates" :key="template.id" class="card flex items-start gap-3 p-3">
          <ScrollText class="mt-0.5 h-4 w-4 text-accent" />
          <div class="min-w-0 flex-1">
            <p class="truncate font-medium">{{ template.name }}</p>
            <p class="mt-0.5 text-xs text-muted">
              {{ template.model }} · t={{ template.temperature }} · max {{ template.max_tokens }}
            </p>
          </div>
          <div class="flex gap-1">
            <button class="btn-ghost px-2 py-1 text-xs" @click="openPreview(template)">Превью</button>
            <button class="btn-ghost px-2 py-1 text-xs" :disabled="!canEdit" @click="openEdit(template)">Изменить</button>
            <button class="btn-ghost px-2 py-1 text-xs text-rose-400" :disabled="!canEdit" @click="remove(template)">
              <Trash2 class="h-3.5 w-3.5" />
            </button>
          </div>
        </div>
      </section>

      <section class="space-y-2">
        <h2 class="text-xs uppercase tracking-wide text-muted">Системные</h2>
        <div v-for="template in systemTemplates" :key="template.id" class="card flex items-start gap-3 p-3">
          <ScrollText class="mt-0.5 h-4 w-4 text-muted" />
          <div class="min-w-0 flex-1">
            <p class="truncate font-medium">{{ template.name }} <span class="chip ml-1">system</span></p>
            <p class="mt-0.5 text-xs text-muted">{{ template.model }} · t={{ template.temperature }}</p>
          </div>
          <div class="flex gap-1">
            <button class="btn-ghost px-2 py-1 text-xs" @click="openPreview(template)">Превью</button>
            <button class="btn-ghost px-2 py-1 text-xs" :disabled="!canEdit" @click="duplicate(template)">
              <Copy class="mr-1 h-3.5 w-3.5" /> Дублировать
            </button>
          </div>
        </div>
      </section>
    </div>

    <DrawerPanel :open="editorOpen" :title="editingId === null ? 'Новый шаблон' : 'Шаблон промпта'" @close="editorOpen = false">
      <div class="space-y-4">
        <label class="block text-sm">
          <span class="flex items-center gap-1.5">Название <InfoHint text="Понятное имя шаблона — оно видно в настройках чата." /></span>
          <input v-model="draft.name" class="input mt-1" maxlength="120" placeholder="Например: Мрачный рассказчик" />
        </label>

        <div class="block text-sm">
          <span class="flex items-center gap-1.5">
            Системный промпт
            <InfoHint text="Базовые инструкции для модели. Вставляйте плейсхолдеры кликом — они подставят данные мира и чата." />
          </span>
          <div class="mt-1.5 flex flex-wrap gap-1">
            <button
              v-for="placeholder in PLACEHOLDERS"
              :key="placeholder.token"
              type="button"
              class="chip text-xs hover:border-accent/60 hover:text-accent"
              @click="insertPlaceholder(placeholder.token)"
            >
              {{ placeholder.token }}
            </button>
          </div>
          <textarea ref="bodyRef" v-model="draft.system_prompt_body" class="input mt-2 min-h-40 font-mono text-xs" />
          <dl class="mt-2 space-y-1 text-xs text-muted">
            <div v-for="placeholder in PLACEHOLDERS" :key="`legend-${placeholder.token}`" class="flex gap-2">
              <dt class="shrink-0 font-mono text-accent">{{ placeholder.token }}</dt>
              <dd>— {{ placeholder.hint }}</dd>
            </div>
          </dl>
        </div>

        <div class="grid grid-cols-2 gap-3 text-sm">
          <label>
            <span class="flex items-center gap-1.5">temperature <InfoHint text="Насколько креативным будет ответ: 0 — предсказуемо, 2 — максимально свободно." /></span>
            <input v-model.number="draft.temperature" type="number" min="0" max="2" step="0.1" class="input mt-1" />
          </label>
          <label>
            <span class="flex items-center gap-1.5">top_p <InfoHint text="Отбор вероятных слов: 1 — учитывать все, ближе к 0 — только самые очевидные." /></span>
            <input v-model.number="draft.top_p" type="number" min="0" max="1" step="0.05" class="input mt-1" />
          </label>
          <label>
            <span class="flex items-center gap-1.5">max_tokens <InfoHint text="Максимальная длина ответа в токенах (примерно 4 символа на токен)." /></span>
            <input v-model.number="draft.max_tokens" type="number" min="128" max="8000" step="64" class="input mt-1" />
          </label>
        </div>

        <div class="space-y-2">
          <p class="flex items-center gap-1.5 text-sm">
            Few-shot примеры
            <InfoHint text="Пары «запрос → ответ», которые показывают модели желаемый стиль. Необязательно." />
          </p>
          <div v-for="(pair, index) in draft.few_shot_examples" :key="index" class="rounded-lg border border-edge/60 p-2">
            <p class="text-xs uppercase tracking-wide text-muted">{{ pair.role === 'user' ? 'Пользователь' : 'Персонаж' }}</p>
            <textarea v-model="pair.content" class="input mt-1 min-h-12" />
          </div>
          <div class="flex gap-2">
            <button class="btn-ghost text-xs" @click="addExample"><Plus class="h-3.5 w-3.5" /> Пара</button>
            <button
              v-if="draft.few_shot_examples.length"
              class="btn-ghost text-xs text-rose-400"
              @click="removeExample(draft.few_shot_examples.length - 2)"
            >
              Убрать последнюю
            </button>
          </div>
        </div>

        <button class="btn-primary w-full" :disabled="saving || !canEdit" @click="save">
          {{ saving ? 'Сохраняем…' : 'Сохранить' }}
        </button>
      </div>
    </DrawerPanel>

    <ModalDialog :open="previewOpen" title="Превью шаблона" @close="previewOpen = false">
      <div class="space-y-3">
        <label class="block text-sm">
          <span class="flex items-center gap-1.5">Мир для превью <InfoHint text="Плейсхолдеры подставят данные выбранного мира." /></span>
          <UiSelect :model-value="String(previewWorldId ?? '')" class="mt-1" :options="previewWorldOptions" aria-label="Мир для превью" @update:model-value="(v) => (previewWorldId = Number(v) || 0)" />
        </label>
        <button class="btn-primary" :disabled="previewLoading || !previewWorldId" @click="runPreview">
          {{ previewLoading ? 'Считаем…' : 'Показать' }}
        </button>
        <div v-if="previewResult" class="space-y-2">
          <p class="text-xs text-muted">Токены: {{ previewResult.tokens }} ({{ previewResult.zone }})</p>
          <pre class="max-h-72 overflow-y-auto whitespace-pre-wrap rounded-lg border border-edge/60 bg-canvas/60 p-3 text-xs">{{ previewResult.rendered }}</pre>
        </div>
      </div>
    </ModalDialog>
  </AppShell>
</template>
