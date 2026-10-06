<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { renderMarkdown } from '@/lib/markdown';

const props = defineProps<{ text: string }>();

// Рендерим markdown по мере стрима: финальный ответ показывается той же разметкой,
// поэтому при завершении генерации блок не «прыгает». Обновляем не чаще кадра.
const rendered = ref('');
let raf = 0;

watch(
  () => props.text,
  () => {
    if (raf) return;
    raf = requestAnimationFrame(() => {
      raf = 0;
      rendered.value = renderMarkdown(props.text);
    });
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  if (raf) cancelAnimationFrame(raf);
});
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -- markdown-it + KaTeX + DOMPurify, см. src/lib/markdown.ts -->
  <div class="prose-chat streaming-md" aria-live="polite" v-html="rendered" />
</template>
