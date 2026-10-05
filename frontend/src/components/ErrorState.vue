<script setup lang="ts">
import { AlertTriangle } from 'lucide-vue-next';

defineProps<{
  title?: string;
  description?: string;
}>();

const emit = defineEmits<{
  retry: [];
}>();
</script>

<template>
  <div class="flex flex-col items-center gap-3 rounded-2xl border border-red-400/30 bg-red-500/5 px-4 py-6 text-center">
    <AlertTriangle class="h-6 w-6 text-red-400" />
    <div>
      <p class="font-medium">{{ title ?? 'Не удалось загрузить' }}</p>
      <p class="mt-1 text-sm text-muted">{{ description ?? 'Проверьте соединение и попробуйте снова.' }}</p>
    </div>
    <button class="btn-ghost" @click="emit('retry')">Повторить</button>
  </div>
</template>
