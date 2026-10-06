<script setup lang="ts">
import { computed } from 'vue';
import { renderMarkdown } from '@/lib/markdown';

const props = defineProps<{ content: string }>();

const rendered = computed(() => renderMarkdown(props.content));
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -- markdown-it + KaTeX + DOMPurify, см. src/lib/markdown.ts -->
  <div class="prose-chat" v-html="rendered" />
</template>
