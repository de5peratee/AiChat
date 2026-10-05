<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Copy, Lock, Plus, ScrollText, Trash2, Wand2 } from 'lucide-vue-next';
import AppShell from '@/components/AppShell.vue';
import DrawerPanel from '@/components/DrawerPanel.vue';
import EmptyState from '@/components/EmptyState.vue';
import ModalDialog from '@/components/ModalDialog.vue';
import { useAuthStore } from '@/stores/auth';
import { useWorldsStore } from '@/stores/worlds';
import { useUiStore } from '@/stores/ui';
import { apiErrorMessage } from '@/api/client';
import type { PromptTemplate } from '@/api/types';

const auth = useAuthStore();
const worlds = useWorldsStore();
const ui = useUiStore();

const PLACEHOLDERS = ['{{world_lore}}', '{{persona}}', '{{location}}', '{{history_summary}}', '{{recent_history}}'];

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
const previewResult = ref<{ rendered: string; tokens: number; zone: string } | null>(null);
const previewLoading = ref(false);

const canEdit = computed(() => auth.isPro);
const systemTemplates = computed(() => worlds.templates.filter((t) => t.is_system));
const ownTemplates = computed(() => worlds.templates.filter((t) => !t.is_system));

onMounted(() => {
  void worlds.loadTemplates();
  if (!worlds.items.length) void worlds.load();
});

function openCreate(): void {
  editingId.value = null;
  draft.value = {
    name: '',
    system_prompt_body: 'Ты — рассказчик в мире «{{world_lore}}». Персона: {{persona}}. Локация: {{location}}.',
    temperature: 0.8,
    top_p: 1,
    max_tokens: 1024,
    model: 'gpt-4o-mini',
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

      <div class="flex items-center justify-between">
        <p class="text-sm text-muted">Шаблон задаёт системный промпт, параметры генерации и примеры. Выбирается на чат в правой панели.</p>
        <button class="btn-primary" :disabled="!canEdit" @click="openCreate"><Plus class="h-4 w-4" /> Создать</button>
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
      <div class="space-y-3">
        <label class="block text-sm">Название <input v-model="draft.name" class="input mt-1" maxlength="120" /></label>

        <div class="flex flex-wrap gap-1">
          <button
            v-for="placeholder in PLACEHOLDERS"
            :key="placeholder"
            class="chip text-xs hover:text-accent"
            @click="insertPlaceholder(placeholder)"
          >
            {{ placeholder }}
          </button>
        </div>

        <label class="block text-sm">Системный промпт
          <textarea ref="bodyRef" v-model="draft.system_prompt_body" class="input mt-1 min-h-40" />
        </label>

        <div class="grid grid-cols-2 gap-2 text-sm">
          <label>temperature
            <input v-model.number="draft.temperature" type="number" min="0" max="2" step="0.1" class="input mt-1" />
          </label>
          <label>top_p
            <input v-model.number="draft.top_p" type="number" min="0" max="1" step="0.05" class="input mt-1" />
          </label>
          <label>max_tokens
            <input v-model.number="draft.max_tokens" type="number" min="128" max="8000" step="64" class="input mt-1" />
          </label>
          <label>model
            <input v-model="draft.model" class="input mt-1" maxlength="60" />
          </label>
        </div>

        <div class="space-y-2">
          <p class="text-sm">Few-shot примеры</p>
          <div v-for="(pair, index) in draft.few_shot_examples" :key="index" class="rounded-lg border border-edge/60 p-2">
            <p class="text-xs text-muted">{{ pair.role }}</p>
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
        <label class="block text-sm">Мир для превью
          <select v-model.number="previewWorldId" class="input mt-1">
            <option v-for="world in worlds.items" :key="world.id" :value="world.id">{{ world.title }}</option>
          </select>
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
