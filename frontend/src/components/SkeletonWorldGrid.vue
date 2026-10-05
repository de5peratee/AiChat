<script setup lang="ts">
withDefaults(defineProps<{ count?: number }>(), { count: 6 });
</script>

<template>
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-hidden="true">
    <div v-for="n in count" :key="n" class="card overflow-hidden">
      <div class="skeleton h-36 rounded-none" />
      <div class="space-y-2 p-3">
        <div class="skeleton h-4 w-2/3 rounded-md" />
        <div class="skeleton h-3 w-full rounded-md" />
        <div class="skeleton h-3 w-4/5 rounded-md" />
      </div>
    </div>
  </div>
</template>
