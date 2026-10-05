<script setup lang="ts">
import { computed, watch } from 'vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppTopbar from '@/components/AppTopbar.vue';
import { useMediaQuery } from '@/composables/useMediaQuery';
import { useUiStore } from '@/stores/ui';
import { useWorldsStore } from '@/stores/worlds';
import { useChatStore } from '@/stores/chat';

const ui = useUiStore();
const worlds = useWorldsStore();
const chat = useChatStore();

const isDesktop = useMediaQuery('(min-width: 1024px)');

/** Тонкая полоса загрузки — общий индикатор подгрузки и генерации (см. DESIGN.md) */
const loading = computed(() => worlds.loading || chat.chatsLoading || chat.messagesLoading || chat.isStreaming);

// На десктопе мобильный drawer не нужен — закрываем, чтобы не оставался висеть
watch(isDesktop, (desktop) => {
  if (desktop) ui.mobileSidebarOpen = false;
});
</script>

<template>
  <div class="flex h-full">
    <!-- Desktop sidebar: монтируем только на desktop (без дублей запросов на мобилке) -->
    <AppSidebar v-if="isDesktop" />

    <!-- Mobile drawer -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200"
        enter-from-class="-translate-x-full"
        leave-active-class="transition duration-200"
        leave-to-class="-translate-x-full"
      >
        <div v-if="ui.mobileSidebarOpen" class="fixed inset-0 z-40 flex lg:hidden">
          <AppSidebar force-expanded />
          <button class="flex-1 bg-black/50" aria-label="Закрыть меню" @click="ui.mobileSidebarOpen = false" />
        </div>
      </Transition>
    </Teleport>

    <div class="flex min-w-0 flex-1 flex-col">
      <div class="relative h-0.5 overflow-hidden bg-transparent">
        <div
          v-if="loading"
          class="absolute inset-y-0 left-0 w-1/3 animate-shimmer rounded-full bg-gradient-to-r from-accent to-accent-2"
        />
      </div>
      <AppTopbar>
        <slot name="header" />
      </AppTopbar>
      <main class="min-h-0 flex-1 overflow-hidden">
        <slot />
      </main>
    </div>
  </div>
</template>
