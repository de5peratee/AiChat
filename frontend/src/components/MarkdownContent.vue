<script lang="ts">
import MarkdownIt from 'markdown-it';
import DOMPurify from 'dompurify';

// Синглтоны уровня модуля: MarkdownIt и DOMPurify-hook создаются один раз на приложение,
// а не на каждый экземпляр компонента (иначе число глобальных hook'ов растёт O(n)).
const md = new MarkdownIt({ html: false, linkify: true, breaks: true });

DOMPurify.addHook('afterSanitizeAttributes', (node) => {
  if (node.tagName === 'A') {
    node.setAttribute('target', '_blank');
    node.setAttribute('rel', 'noopener noreferrer');
  }
});
</script>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ content: string }>();

const rendered = computed(() => DOMPurify.sanitize(md.render(props.content), { ADD_ATTR: ['target', 'rel'] }));
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -- markdown-it + DOMPurify, см. tickets/frontend/README.md -->
  <div class="prose-chat" v-html="rendered" />
</template>
