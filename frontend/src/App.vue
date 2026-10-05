<script setup lang="ts">
import { RouterView } from 'vue-router';
import ToastHost from '@/components/ToastHost.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
</script>

<template>
  <RouterView />
  <CommandPalette v-if="auth.isAuthed" />
  <ToastHost />
</template>
