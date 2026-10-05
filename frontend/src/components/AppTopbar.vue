<script setup lang="ts">
import { useUiStore } from '@/stores/ui';
import { useChatStore } from '@/stores/chat';

const ui = useUiStore();
const chat = useChatStore();
</script>

<template>
  <header class="flex h-12 items-center gap-3 border-b border-edge bg-surface/40 px-3">
    <button class="btn-ghost px-2 py-1 lg:hidden" aria-label="Открыть меню" @click="ui.mobileSidebarOpen = true">☰</button>
    <div class="min-w-0 flex-1">
      <slot />
    </div>
    <span v-if="chat.isStreaming" class="hidden items-center gap-1.5 text-xs text-accent sm:flex">
      <span class="h-2 w-2 animate-pulse rounded-full bg-accent" /> генерация…
    </span>
    <button class="btn-ghost px-2 py-1 text-xs" @click="ui.commandPaletteOpen = true">
      Поиск <kbd class="ml-1 rounded border border-edge px-1">Ctrl K</kbd>
    </button>
    <button class="btn-ghost px-2 py-1" :aria-label="ui.theme === 'dark' ? 'Светлая тема' : 'Тёмная тема'" @click="ui.toggleTheme()">
      {{ ui.theme === 'dark' ? '☀️' : '🌙' }}
    </button>
  </header>
</template>
