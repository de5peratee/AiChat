<script setup lang="ts">
import { Check, ChevronDown } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

export interface SelectOption {
  value: string;
  label: string;
  hint?: string;
}

const props = withDefaults(
  defineProps<{
    modelValue: string;
    options: SelectOption[];
    ariaLabel?: string;
    disabled?: boolean;
    placeholder?: string;
  }>(),
  { ariaLabel: 'Выбор', disabled: false, placeholder: 'Выберите…' },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const open = ref(false);
const root = ref<HTMLElement | null>(null);

const selected = computed(() => props.options.find((o) => o.value === props.modelValue) ?? null);

function toggle(): void {
  if (props.disabled) return;
  open.value = !open.value;
}

function choose(value: string): void {
  emit('update:modelValue', value);
  open.value = false;
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') open.value = false;
  if ((event.key === 'Enter' || event.key === ' ') && document.activeElement === root.value) {
    event.preventDefault();
    toggle();
  }
  if (open.value && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
    event.preventDefault();
    const idx = props.options.findIndex((o) => o.value === props.modelValue);
    const next = event.key === 'ArrowDown' ? idx + 1 : idx - 1;
    const clamped = Math.min(Math.max(next, 0), props.options.length - 1);
    const opt = props.options[clamped];
    if (opt) choose(opt.value);
  }
}

function onOutside(event: MouseEvent): void {
  if (root.value && !root.value.contains(event.target as Node)) open.value = false;
}

if (typeof window !== 'undefined') window.addEventListener('mousedown', onOutside);
onBeforeUnmount(() => {
  if (typeof window !== 'undefined') window.removeEventListener('mousedown', onOutside);
});
</script>

<template>
  <div ref="root" class="relative" @keydown="onKeydown">
    <button
      type="button"
      :aria-label="ariaLabel"
      :aria-expanded="open"
      aria-haspopup="listbox"
      :disabled="disabled"
      class="input flex w-full items-center justify-between gap-2 text-left"
      :class="{ 'opacity-60': disabled }"
      @click="toggle"
    >
      <span class="truncate">{{ selected?.label ?? placeholder }}</span>
      <ChevronDown class="h-4 w-4 shrink-0 text-muted transition-transform" :class="{ 'rotate-180': open }" />
    </button>
    <ul
      v-if="open"
      role="listbox"
      class="card absolute z-30 mt-1 max-h-60 w-full overflow-y-auto p-1"
    >
      <li v-if="!options.length" class="px-3 py-2 text-sm text-muted">Нет вариантов</li>
      <li v-for="opt in options" :key="opt.value">
        <button
          type="button"
          role="option"
          :aria-selected="opt.value === modelValue"
          class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm hover:bg-accent/10"
          @click="choose(opt.value)"
        >
          <Check v-if="opt.value === modelValue" class="h-4 w-4 text-accent" />
          <span v-else class="h-4 w-4" />
          <span class="min-w-0 flex-1">
            <span class="block truncate">{{ opt.label }}</span>
            <span v-if="opt.hint" class="block truncate text-xs text-muted">{{ opt.hint }}</span>
          </span>
        </button>
      </li>
    </ul>
  </div>
</template>
