<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ text: string; caret?: boolean }>();

/**
 * Разбиваем по код-поинтам и спецставим каждый символ: существующие элементы
 * Vue переиспользует (по индексу), поэтому анимируются только новые — получается
 * плавное «проявление» стрима без рывков и перерисовки всей строки.
 */
const chars = computed(() => Array.from(props.text));
</script>

<template>
  <div class="prose-chat animated-text" aria-live="polite">
    <span v-for="(ch, index) in chars" :key="index" class="animated-char">{{ ch }}</span><span v-if="caret" class="stream-caret" />
  </div>
</template>
