<script setup lang="ts">
import type { Component } from 'vue';
import { Sparkles } from 'lucide-vue-next';

withDefaults(
  defineProps<{
    title: string;
    description?: string;
    icon?: Component;
  }>(),
  { icon: undefined, description: undefined },
);
</script>

<template>
  <div class="glass animate-fade-up flex flex-col items-center justify-center gap-3 rounded-3xl border-dashed px-6 py-12 text-center">
    <div class="grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-accent/15 to-accent-2/15 text-accent">
      <component :is="icon ?? Sparkles" class="h-6 w-6" />
    </div>
    <h3 class="text-base font-semibold">{{ title }}</h3>
    <p v-if="description" class="max-w-md text-sm text-muted">{{ description }}</p>
    <slot />
  </div>
</template>
