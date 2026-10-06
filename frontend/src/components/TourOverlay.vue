<script setup lang="ts">
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { buildTourSteps, type TourStep } from '@/components/tourSteps';
import { useUiStore } from '@/stores/ui';
import { useChatStore } from '@/stores/chat';

const ui = useUiStore();
const chat = useChatStore();
const router = useRouter();
const route = useRoute();

const steps = ref<TourStep[]>([]);
const index = ref(0);
const rect = ref<DOMRect | null>(null);
const tooltip = ref<HTMLElement | null>(null);
const tooltipPos = ref({ top: 0, left: 0 });
let highlighted: HTMLElement | null = null;

const step = computed(() => steps.value[index.value] ?? null);
const isLast = computed(() => index.value === steps.value.length - 1);

function clearHighlight(): void {
  highlighted?.classList.remove('tour-highlight');
  highlighted = null;
}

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
  if (!ui.tourOpen || !step.value) return;
  const selector = step.value.selector;
  const el = selector ? (document.querySelector(selector) as HTMLElement | null) : null;

  // Подсвечиваемый элемент может быть скрыт (например, действия сообщения
  // показываются по hover) — форсим видимость классом .tour-highlight.
  if (highlighted && highlighted !== el) highlighted.classList.remove('tour-highlight');
  if (el) el.classList.add('tour-highlight');
  highlighted = el;

  rect.value = el ? el.getBoundingClientRect() : null;
  positionTooltip();
}

async function waitForSelector(selector: string, timeout = 2000): Promise<void> {
  if (!selector) return;
  const started = Date.now();
  while (!document.querySelector(selector) && Date.now() - started < timeout) {
    await new Promise((resolve) => window.setTimeout(resolve, 60));
  }
}

async function goTo(): Promise<void> {
  const current = step.value;
  if (!current) return;

  if (current.path && route.fullPath !== current.path) {
    await router.push(current.path);
  }
  await nextTick();
  await waitForSelector(current.selector);
  const el = current.selector ? document.querySelector(current.selector) : null;
  el?.scrollIntoView({ block: 'center', behavior: 'auto' });
  await nextTick();
  measure();
}

function onKeydown(event: KeyboardEvent): void {
  if (!ui.tourOpen) return;
  if (event.key === 'Escape') ui.closeTour();
  if (event.key === 'ArrowRight' && !isLast.value) index.value++;
  if (event.key === 'ArrowLeft' && index.value > 0) index.value--;
}

watch(index, () => void goTo());

watch(
  () => ui.tourOpen,
  async (open) => {
    if (!open) {
      clearHighlight();
      return;
    }
    index.value = 0;
    steps.value = buildTourSteps(chat.current?.id ?? chat.chats[0]?.id ?? null);
    await nextTick();
    await goTo();
  },
);

onMounted(() => {
  window.addEventListener('resize', measure);
  window.addEventListener('scroll', measure, true);
  window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
  clearHighlight();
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
    <div v-if="ui.tourOpen && step" class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" aria-label="Туториал">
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
          <span class="text-xs text-muted">{{ index + 1 }} / {{ steps.length }}</span>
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
