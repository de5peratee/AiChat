<script setup lang="ts">
import AppSidebar from '@/components/AppSidebar.vue';
import AppTopbar from '@/components/AppTopbar.vue';
import { useUiStore } from '@/stores/ui';

const ui = useUiStore();
</script>

<template>
  <div class="flex h-full">
    <!-- Desktop sidebar -->
    <div class="hidden lg:block">
      <AppSidebar />
    </div>

    <!-- Mobile drawer -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-200"
        enter-from-class="-translate-x-full"
        leave-active-class="transition duration-200"
        leave-to-class="-translate-x-full"
      >
        <div v-if="ui.mobileSidebarOpen" class="fixed inset-0 z-40 flex lg:hidden">
          <AppSidebar />
          <button class="flex-1 bg-black/50" aria-label="Закрыть меню" @click="ui.mobileSidebarOpen = false" />
        </div>
      </Transition>
    </Teleport>

    <div class="flex min-w-0 flex-1 flex-col">
      <AppTopbar>
        <slot name="header" />
      </AppTopbar>
      <main class="min-h-0 flex-1 overflow-hidden">
        <slot />
      </main>
    </div>
  </div>
</template>
