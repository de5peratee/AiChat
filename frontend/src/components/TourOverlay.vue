<script setup lang="ts">
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useUiStore } from '@/stores/ui';

interface TourStep {
  selector: string;
  title: string;
  text: string;
}

const STEPS: TourStep[] = [
  { selector: '[data-tour="new-chat"]', title: 'Новый чат', text: 'Создайте чат в любом из миров — персонаж сразу вступит в роль.' },
  { selector: '[data-tour="chats"]', title: 'Ваши чаты', text: 'Важные диалоги закрепляйте булавкой — они поднимутся наверх. Список сам обновляется после ответов ИИ.' },
  { selector: '[data-tour="worlds"]', title: 'Миры', text: 'Здесь живут ваши вселенные: персоны, лор, локации и промпты.' },
  { selector: '[data-tour="search"]', title: 'Поиск', text: 'Ctrl+K — мгновенный поиск по чатам и мирам из любого места.' },
  { selector: '[data-tour="theme"]', title: 'Тема', text: 'Светлая и тёмная тема — переключается одной кнопкой и запоминается.' },
  { selector: '[data-tour="profile"]', title: 'Профиль', text: 'Имя, аватар, статистика — здесь же выход из аккаунта.' },
  { selector: '[data-tour="settings"]', title: 'Настройки', text: 'Оформление (7 палитр, включая чёрно-белую), персоны и повторный запуск этого туториала.' },
];

const ui = useUiStore();
const index = ref(0);
const rect = ref<DOMRect | null>(null);
const tooltip = ref<HTMLElement | null>(null);
const tooltipPos = ref({ top: 0, left: 0 });

const step = computed(() => STEPS[index.value]);
const isLast = computed(() => index.value === STEPS.length - 1);

function positionTooltip(): void {
  const pad = 12;
  const width = tooltip.value?.offsetWidth ?? 320;
  const height = tooltip.value?.offsetHeight ?? 150;
  const r = rect.value;
  if (!r) {
    tooltipPos.value = { top: window.innerHeight / 2 - height / 2, left: window.innerWidth / 2 - width / 2 };
    return;
  }
  let top = r.bottom + pad;
  const left = Math.min(Math.max(pad, r.left), window.innerWidth - width - pad);
  if (top + height > window.innerHeight - pad) top = Math.max(pad, r.top - height - pad);
  tooltipPos.value = { top, left };
}

function measure(): void {
  if (!ui.tourOpen) return;
  const el = document.querySelector(step.value.selector);
  rect.value = el ? el.getBoundingClientRect() : null;
  positionTooltip();
}

function onKeydown(event: KeyboardEvent): void {
  if (!ui.tourOpen) return;
  if (event.key === 'Escape') ui.closeTour();
  if (event.key === 'ArrowRight' && !isLast.value) index.value++;
  if (event.key === 'ArrowLeft' && index.value > 0) index.value--;
}

watch(index, async () => {
  await nextTick();
  measure();
});

watch(
  () => ui.tourOpen,
  async (open) => {
    if (open) {
      index.value = 0;
      await nextTick();
      measure();
    }
  },
);

onMounted(() => {
  window.addEventListener('resize', measure);
  window.addEventListener('scroll', measure, true);
  window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
  window.removeEventListener('resize', measure);
  window.removeEventListener('scroll', measure, true);
  window.removeEventListener('keydown', onKeydown);
});

function next(): void {
  if (isLast.value) ui.closeTour();
  else index.value++;
}
</script>

<template>
  <Teleport to="body">
    <div v-if="ui.tourOpen" class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="Туториал">
      <div class="absolute inset-0" @click="ui.closeTour()" />

      <div
        v-if="rect"
        class="pointer-events-none absolute rounded-xl ring-2 ring-accent transition-all duration-200"
        :style="{
          top: `${rect.top - 4}px`,
          left: `${rect.left - 4}px`,
          width: `${rect.width + 8}px`,
          height: `${rect.height + 8}px`,
          boxShadow: '0 0 0 9999px rgb(2 6 23 / 0.6)',
        }"
      />
      <div v-else class="pointer-events-none absolute inset-0 bg-slate-950/60" />

      <div
        ref="tooltip"
        class="card absolute w-[320px] max-w-[calc(100vw-24px)] bg-surface/95 p-4 shadow-glass-lg transition-all duration-200"
        :style="{ top: `${tooltipPos.top}px`, left: `${tooltipPos.left}px` }"
      >
        <div class="flex items-start justify-between gap-2">
          <p class="text-sm font-semibold">{{ step.title }}</p>
          <button class="text-muted transition hover:text-ink" aria-label="Закрыть туториал" @click="ui.closeTour()"><X class="h-4 w-4" /></button>
        </div>
        <p class="mt-1.5 text-sm text-muted">{{ step.text }}</p>
        <div class="mt-3 flex items-center justify-between">
          <span class="text-xs text-muted">{{ index + 1 }} / {{ STEPS.length }}</span>
          <div class="flex items-center gap-2">
            <button v-if="index > 0" class="btn-ghost px-2 py-1 text-xs" @click="index--">
              <ChevronLeft class="h-3.5 w-3.5" /> Назад
            </button>
            <button class="btn-primary px-3 py-1 text-xs" @click="next">
              {{ isLast ? 'Готово' : 'Далее' }}<ChevronRight v-if="!isLast" class="h-3.5 w-3.5" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
