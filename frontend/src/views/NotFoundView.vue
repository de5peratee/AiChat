<script setup lang="ts">
import { Compass } from 'lucide-vue-next';
import EmptyState from '@/components/EmptyState.vue';
</script>

<template>
  <div class="grid min-h-full place-items-center p-6">
    <EmptyState title="Страница потерялась в тумане" description="Проверьте адрес или вернитесь к мирам — там всё на месте." :icon="Compass">
      <RouterLink to="/worlds" class="btn-primary">К мирам</RouterLink>
    </EmptyState>
  </div>
</template>
