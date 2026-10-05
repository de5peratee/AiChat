<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { useUiStore } from '@/stores/ui';

const ui = useUiStore();
</script>

<template>
  <div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-80 flex-col gap-2" aria-live="polite">
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="translate-y-2 opacity-0"
    >
      <div
        v-for="toast in ui.toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-2 rounded-xl border px-3 py-2.5 text-sm shadow-lg"
        :class="{
          'border-edge bg-surface': toast.kind === 'info',
          'border-emerald-500/40 bg-emerald-500/10 text-emerald-300': toast.kind === 'success',
          'border-rose-500/40 bg-rose-500/10 text-rose-300': toast.kind === 'error',
        }"
      >
        <span class="flex-1">{{ toast.message }}</span>
        <button class="text-muted transition hover:text-ink" aria-label="Закрыть уведомление" @click="ui.dismissToast(toast.id)"><X class="h-4 w-4" /></button>
      </div>
    </TransitionGroup>
  </div>
</template>
