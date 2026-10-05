<script setup lang="ts">
import { computed } from 'vue';
import MarkdownIt from 'markdown-it';
import DOMPurify from 'dompurify';

const props = defineProps<{ content: string }>();

const md = new MarkdownIt({ html: false, linkify: true, breaks: true });

DOMPurify.addHook('afterSanitizeAttributes', (node) => {
  if (node.tagName === 'A') {
    node.setAttribute('target', '_blank');
    node.setAttribute('rel', 'noopener noreferrer');
  }
});

const rendered = computed(() => DOMPurify.sanitize(md.render(props.content), { ADD_ATTR: ['target', 'rel'] }));
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -- markdown-it + DOMPurify, см. tickets/frontend/README.md -->
  <div class="prose-chat" v-html="rendered" />
</template>
