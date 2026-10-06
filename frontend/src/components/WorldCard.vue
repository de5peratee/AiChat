<script setup lang="ts">
import { GitBranch, Pencil, Trash2 } from 'lucide-vue-next';
import { useRouter } from 'vue-router';
import type { World } from '@/api/types';

withDefaults(defineProps<{ world: World; isOwner?: boolean }>(), { isOwner: false });

defineEmits<{ delete: [World]; copy: [World] }>();

const router = useRouter();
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

      <div
        v-if="isOwner"
        class="absolute inset-x-2 bottom-2 flex justify-end gap-1"
      >
        <button
          class="grid h-7 w-7 place-items-center rounded-lg bg-canvas/90 text-muted shadow-glass transition hover:text-accent"
          :aria-label="`Редактировать мир ${world.title}`"
          @click.prevent.stop="router.push({ name: 'world-edit', params: { id: world.id } })"
        >
          <Pencil class="h-3.5 w-3.5" />
        </button>
        <button
          class="grid h-7 w-7 place-items-center rounded-lg bg-canvas/90 text-muted shadow-glass transition hover:text-rose-500"
          :aria-label="`Удалить мир ${world.title}`"
          @click.prevent.stop="$emit('delete', world)"
        >
          <Trash2 class="h-3.5 w-3.5" />
        </button>
      </div>
      <div v-else class="absolute inset-x-2 bottom-2 flex justify-end">
        <button
          class="flex items-center gap-1 rounded-lg bg-canvas/90 px-2 py-1 text-xs text-muted shadow-glass transition hover:text-accent"
          :aria-label="`Скопировать мир ${world.title} себе`"
          @click.prevent.stop="$emit('copy', world)"
        >
          <GitBranch class="h-3.5 w-3.5" /> Скопировать себе
        </button>
      </div>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-3">
      <h3 class="font-semibold leading-tight">{{ world.title }}</h3>
      <p v-if="world.tagline" class="line-clamp-2 text-sm text-muted">{{ world.tagline }}</p>
      <div class="mt-auto flex items-center gap-1.5 pt-2">
        <span v-for="tag in world.tags.slice(0, 3)" :key="tag" class="chip">{{ tag }}</span>
        <button
          v-if="!isOwner && world.owner"
          type="button"
          class="truncate text-xs text-muted transition hover:text-accent"
          :title="`Профиль ${world.owner.name}`"
          @click.prevent.stop="router.push({ name: 'user-profile', params: { id: world.owner.id } })"
        >
          от {{ world.owner.name }}
        </button>
        <span class="ml-auto shrink-0 text-xs text-muted">{{ world.chats_count }} чатов</span>
      </div>
    </div>
  </RouterLink>
</template>
