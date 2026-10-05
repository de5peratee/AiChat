<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{ open: boolean; title: string }>();
const emit = defineEmits<{ close: [] }>();
const panel = ref<HTMLElement | null>(null);

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.open) emit('close');
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150"
      enter-from-class="opacity-0"
      leave-active-class="transition duration-150"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @mousedown.self="emit('close')">
        <div ref="panel" role="dialog" aria-modal="true" :aria-label="title" class="card w-full max-w-lg bg-surface/95 p-5 shadow-glass-lg">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-semibold">{{ title }}</h2>
            <button class="text-muted transition hover:text-ink" aria-label="Закрыть" @click="emit('close')"><X class="h-4 w-4" /></button>
          </div>
          <slot />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
