<script setup lang="ts">
withDefaults(defineProps<{ count?: number }>(), { count: 5 });
</script>

<template>
  <div class="space-y-4" aria-hidden="true">
    <template v-for="n in count" :key="n">
      <div v-if="n % 2 === 0" class="flex justify-end">
        <div class="skeleton h-16 w-2/3 rounded-2xl" />
      </div>
      <div v-else class="flex justify-start">
        <div class="glass flex w-3/4 flex-col gap-2 rounded-2xl p-4">
          <div class="skeleton h-3 w-full rounded-md" />
          <div class="skeleton h-3 w-5/6 rounded-md" />
          <div class="skeleton h-3 w-1/2 rounded-md" />
        </div>
      </div>
    </template>
  </div>
</template>
