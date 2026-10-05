<script setup lang="ts">
import { ShieldAlert } from 'lucide-vue-next';
import { RouterView } from 'vue-router';
import ToastHost from '@/components/ToastHost.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import TourOverlay from '@/components/TourOverlay.vue';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';

const auth = useAuthStore();
const ui = useUiStore();
</script>

<template>
  <RouterView v-slot="{ Component }">
    <Transition name="page" mode="out-in">
      <component :is="Component" />
    </Transition>
  </RouterView>
  <CommandPalette v-if="auth.isAuthed" />
  <TourOverlay v-if="auth.isAuthed" />
  <ToastHost />

  <Teleport to="body">
    <div v-if="ui.ageGateOpen" class="fixed inset-0 z-[70] grid place-items-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-label="Подтверждение возраста">
      <div class="card w-full max-w-sm bg-surface/95 p-5 text-center">
        <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-rose-500/10 text-rose-500" aria-hidden="true"><ShieldAlert class="h-6 w-6" /></div>
        <h2 class="mt-2 text-lg font-semibold">NSFW-мир: подтвердите возраст</h2>
        <p class="mt-1 text-sm text-muted">Этот мир помечен 18+. Подтвердите, что вам есть 18 лет — и действие повторится автоматически.</p>
        <div class="mt-4 flex justify-center gap-2">
          <button class="btn-ghost" @click="ui.declineAgeGate()">Отмена</button>
          <button class="btn-primary" @click="ui.acceptAgeGate()">Мне 18+</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
