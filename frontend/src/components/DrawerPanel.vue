<script setup lang="ts">
import { X } from 'lucide-vue-next';

defineProps<{
  open: boolean;
  title: string;
}>();

const emit = defineEmits<{
  close: [];
}>();
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-200"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-50 bg-black/40" @click="emit('close')" />
    </Transition>
    <Transition
      enter-active-class="transition-transform duration-200"
      enter-from-class="translate-x-full"
      leave-active-class="transition-transform duration-200"
      leave-to-class="translate-x-full"
    >
      <aside
        v-if="open"
        class="fixed inset-y-0 right-0 z-50 w-full max-w-md overflow-y-auto border-l border-edge bg-surface p-4 shadow-2xl"
        role="dialog"
        aria-modal="true"
      >
        <header class="mb-4 flex items-center justify-between">
          <h2 class="font-semibold">{{ title }}</h2>
          <button class="btn-ghost px-2 py-1" aria-label="Закрыть" @click="emit('close')">
            <X class="h-4 w-4" />
          </button>
        </header>
        <slot />
      </aside>
    </Transition>
  </Teleport>
</template>
