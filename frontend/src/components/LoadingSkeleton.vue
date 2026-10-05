<script setup lang="ts">
withDefaults(defineProps<{ rows?: number }>(), { rows: 3 });
</script>

<template>
  <div class="space-y-2" aria-hidden="true">
    <div v-for="row in rows" :key="row" class="h-16 animate-pulse rounded-2xl bg-edge/40" />
  </div>
</template>
