<script setup lang="ts">
defineProps<{
  title: string;
  description?: string;
  icon?: string;
}>();
</script>

<template>
  <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-edge px-6 py-12 text-center">
    <div class="text-3xl" aria-hidden="true">{{ icon ?? '✦' }}</div>
    <h3 class="text-base font-semibold">{{ title }}</h3>
    <p v-if="description" class="max-w-md text-sm text-muted">{{ description }}</p>
    <slot />
  </div>
</template>
