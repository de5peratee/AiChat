<script setup lang="ts">
import { computed, ref } from 'vue';
import { Plus, X } from 'lucide-vue-next';
import { isValidTag, normalizeTag } from '@/lib/worldOptions';

const props = withDefaults(
  defineProps<{
    modelValue: string[];
    max?: number;
    suggestions?: string[];
    placeholder?: string;
  }>(),
  {
    max: 10,
    suggestions: () => [],
    placeholder: 'Введите тег и нажмите Enter',
  },
);

const emit = defineEmits<{ 'update:modelValue': [string[]] }>();

const draft = ref('');
const error = ref('');

const available = computed(() => props.suggestions.filter((tag) => !props.modelValue.includes(tag)).slice(0, 8));

function add(raw: string): void {
  const tag = normalizeTag(raw);
  draft.value = '';
  if (!tag) return;

  if (!isValidTag(tag)) {
    error.value = 'Тег: строчные латинские буквы, цифры и дефис (dark-fantasy).';
    return;
  }
  if (props.modelValue.includes(tag)) {
    error.value = 'Такой тег уже добавлен.';
    return;
  }
  if (props.modelValue.length >= props.max) {
    error.value = `Максимум ${props.max} тегов.`;
    return;
  }

  error.value = '';
  emit('update:modelValue', [...props.modelValue, tag]);
}

function remove(tag: string): void {
  error.value = '';
  emit('update:modelValue', props.modelValue.filter((item) => item !== tag));
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Enter' || event.key === ',') {
    event.preventDefault();
    add(draft.value);
    return;
  }
  if (event.key === 'Backspace' && draft.value === '' && props.modelValue.length) {
    emit('update:modelValue', props.modelValue.slice(0, -1));
  }
}
</script>

<template>
  <div>
    <div class="input flex min-h-[42px] flex-wrap items-center gap-1.5 py-1.5">
      <span
        v-for="tag in modelValue"
        :key="tag"
        class="chip gap-1 border-accent/40 bg-accent/10 text-accent"
      >
        {{ tag }}
        <button type="button" class="transition hover:text-ink" :aria-label="`Удалить тег ${tag}`" @click="remove(tag)">
          <X class="h-3 w-3" />
        </button>
      </span>
      <input
        v-model="draft"
        type="text"
        class="min-w-[8rem] flex-1 bg-transparent text-sm outline-none"
        :placeholder="modelValue.length ? '' : placeholder"
        :aria-label="placeholder"
        @keydown="onKeydown"
        @blur="add(draft)"
      />
    </div>

    <div v-if="available.length" class="mt-1.5 flex flex-wrap items-center gap-1.5">
      <button
        v-for="tag in available"
        :key="tag"
        type="button"
        class="chip border-dashed border-edge text-muted transition hover:border-accent/60 hover:text-accent"
        @click="add(tag)"
      >
        <Plus class="h-3 w-3" /> {{ tag }}
      </button>
    </div>

    <p v-if="error" class="mt-1 text-xs text-rose-400">{{ error }}</p>
    <p v-else class="mt-1 text-xs text-muted">{{ modelValue.length }} / {{ max }} тегов</p>
  </div>
</template>
