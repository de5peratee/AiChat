<script setup lang="ts">
import { ref } from 'vue';
import { Info } from 'lucide-vue-next';

defineProps<{ text: string }>();

const trigger = ref<HTMLElement | null>(null);
const open = ref(false);
const pos = ref({ top: 0, left: 0, placement: 'top' as 'top' | 'bottom' });

function show(): void {
  const el = trigger.value;
  if (!el) return;
  const rect = el.getBoundingClientRect();
  const width = 240;
  let left = rect.left + rect.width / 2 - width / 2;
  left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
  const placement: 'top' | 'bottom' = rect.top < 96 ? 'bottom' : 'top';
  const top = placement === 'top' ? rect.top - 8 : rect.bottom + 8;
  pos.value = { top, left, placement };
  open.value = true;
}

function hide(): void {
  open.value = false;
}
</script>

<template>
  <span
    ref="trigger"
    class="relative inline-flex align-middle"
    @mouseenter="show"
    @mouseleave="hide"
    @focusin="show"
    @focusout="hide"
  >
    <button
      type="button"
      class="text-muted/70 transition hover:text-accent focus-visible:text-accent"
      :aria-label="text"
      @click.prevent.stop
    >
      <Info class="h-3.5 w-3.5" />
    </button>
    <Teleport to="body">
      <span
        v-if="open"
        role="tooltip"
        class="pointer-events-none fixed z-[80] w-60 max-w-[80vw] rounded-xl border border-edge bg-surface px-3 py-2 text-xs font-normal normal-case leading-snug text-ink shadow-glass-lg"
        :style="{
          top: `${pos.top}px`,
          left: `${pos.left}px`,
          transform: pos.placement === 'top' ? 'translateY(-100%)' : 'none',
        }"
      >
        {{ text }}
      </span>
    </Teleport>
  </span>
</template>
