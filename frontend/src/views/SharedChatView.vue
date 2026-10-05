<script setup lang="ts">
import { Link2 } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '@/api/client';
import MarkdownContent from '@/components/MarkdownContent.vue';
import EmptyState from '@/components/EmptyState.vue';
import type { SharedChat } from '@/api/types';

const route = useRoute();
const chat = ref<SharedChat | null>(null);
const state = ref<'loading' | 'ready' | 'gone' | 'missing'>('loading');

onMounted(async () => {
  try {
    const { data } = await api.get<{ data: SharedChat }>(`/shared/chats/${route.params.token}`);
    chat.value = data.data;
    state.value = 'ready';
  } catch (error) {
    const status = (error as { response?: { status?: number } }).response?.status;
    state.value = status === 410 ? 'gone' : 'missing';
  }
});
</script>

<template>
  <div class="mx-auto max-w-3xl p-4 sm:p-6">
    <div v-if="state === 'loading'"><div class="h-48 animate-pulse rounded-2xl bg-edge/40" /></div>
    <EmptyState v-else-if="state === 'gone'" title="Ссылка истекла" description="Владелец ограничил срок доступа к этому диалогу." />
    <EmptyState v-else-if="state === 'missing'" title="Диалог не найден" description="Ссылка отозвана или никогда не существовала." :icon="Link2" />

    <template v-else-if="chat">
      <header class="card mb-4 p-4">
        <p class="text-xs uppercase tracking-wide text-muted">Публичный диалог</p>
        <h1 class="text-lg font-semibold">{{ chat.title }}</h1>
        <p class="text-sm text-muted">
          {{ chat.world_title }}<template v-if="chat.persona_name"> · {{ chat.persona_name }}</template>
        </p>
      </header>
      <div class="space-y-3">
        <article
          v-for="(message, index) in chat.messages"
          :key="index"
          class="rounded-2xl border px-4 py-3"
          :class="message.role === 'user' ? 'ml-auto max-w-[85%] border-accent/40 bg-accent/10' : 'max-w-[85%] border-edge bg-surface'"
        >
          <MarkdownContent v-if="message.role === 'assistant'" :content="message.content" />
          <p v-else class="whitespace-pre-wrap text-sm">{{ message.content }}</p>
        </article>
      </div>
      <p class="mt-6 text-center text-sm text-muted">
        Это read-only копия.
        <RouterLink to="/worlds" class="text-accent">Создайте свой диалог →</RouterLink>
      </p>
    </template>
  </div>
</template>
