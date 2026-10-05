<script setup lang="ts">
withDefaults(defineProps<{ rows?: number; variant?: 'line' | 'card' | 'bubble' }>(), { rows: 3, variant: 'card' });
</script>

<template>
  <div class="space-y-2" aria-hidden="true">
    <div
      v-for="row in rows"
      :key="row"
      class="skeleton"
      :class="{
        'h-4 w-3/4 rounded-md': variant === 'line',
        'h-16 rounded-2xl': variant === 'card',
        'h-20 rounded-2xl': variant === 'bubble',
      }"
    />
  </div>
</template>
