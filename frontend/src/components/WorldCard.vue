<script setup lang="ts">
import type { World } from '@/api/types';

defineProps<{ world: World }>();
</script>

<template>
  <RouterLink
    :to="{ name: 'world-detail', params: { id: world.id } }"
    class="card group flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:border-accent/50 animate-fade-up"
  >
    <div class="relative h-36 w-full bg-gradient-to-br from-accent/30 via-accent-2/20 to-surface">
      <img
        v-if="world.cover_image_url"
        :src="world.cover_image_url"
        :alt="`Обложка мира «${world.title}»`"
        class="h-full w-full object-cover"
      />
      <span v-if="world.nsfw" class="absolute right-2 top-2 rounded-full bg-rose-600/90 px-2 py-0.5 text-xs text-white">18+</span>
      <span class="absolute left-2 top-2 chip bg-canvas/80">{{ world.genre }}</span>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-3">
      <h3 class="font-semibold leading-tight">{{ world.title }}</h3>
      <p v-if="world.tagline" class="line-clamp-2 text-sm text-muted">{{ world.tagline }}</p>
      <div class="mt-auto flex items-center gap-1.5 pt-2">
        <span v-for="tag in world.tags.slice(0, 3)" :key="tag" class="chip">{{ tag }}</span>
        <span class="ml-auto text-xs text-muted">{{ world.chats_count }} чатов</span>
      </div>
    </div>
  </RouterLink>
</template>
