<script setup lang="ts">
import { useId } from 'vue';

withDefaults(defineProps<{ label?: string; size?: 'sm' | 'md' }>(), { label: '', size: 'md' });

// Уникальные id градиентов, чтобы несколько индикаторов на странице не конфликтовали.
const uid = useId();
const gradientId = `think-grad-${uid}`;
</script>

<template>
  <span class="thinking-indicator" :class="`thinking-indicator--${size}`" role="status">
    <span class="thinking-orb" aria-hidden="true">
      <span class="thinking-halo" />
      <svg class="thinking-svg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient :id="gradientId" x1="4" y1="3" x2="20" y2="21" gradientUnits="userSpaceOnUse">
            <stop offset="0" style="stop-color: rgb(var(--accent))" />
            <stop offset="1" style="stop-color: rgb(var(--accent-2))" />
          </linearGradient>
        </defs>
        <path
          class="thinking-star"
          d="M12 2.4c.5 3.9 1.6 6.4 3.2 8 1.6 1.6 4.1 2.7 8 3.2-3.9.5-6.4 1.6-8 3.2-1.6 1.6-2.7 4.1-3.2 8-.5-3.9-1.6-6.4-3.2-8-1.6-1.6-4.1-2.7-8-3.2 3.9-.5 6.4-1.6 8-3.2 1.6-1.6 2.7-4.1 3.2-8Z"
          :fill="`url(#${gradientId})`"
        />
        <circle class="thinking-glint thinking-glint--a" cx="18.4" cy="5.6" r="1.5" />
        <circle class="thinking-glint thinking-glint--b" cx="5.8" cy="17.6" r="1.1" />
        <circle class="thinking-glint thinking-glint--c" cx="17.4" cy="17.8" r="0.9" />
      </svg>
    </span>
    <span v-if="label" class="thinking-label">{{ label }}</span>
  </span>
</template>
