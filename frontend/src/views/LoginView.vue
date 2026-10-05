<script setup lang="ts">
import { Sparkles } from 'lucide-vue-next';
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { apiErrorMessage } from '@/api/client';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const email = ref('user@demo.local');
const password = ref('password123');
const error = ref('');

async function submit(): Promise<void> {
  error.value = '';
  try {
    await auth.login(email.value, password.value);
    await router.push((route.query.redirect as string) || '/worlds');
  } catch (e) {
    error.value = apiErrorMessage(e);
  }
}
</script>

<template>
  <div class="grid min-h-full place-items-center p-4">
    <div class="card w-full max-w-sm p-6">
      <div class="mb-5 text-center">
        <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-accent to-accent-2 text-accent-ink shadow-glass"><Sparkles class="h-6 w-6" /></div>
        <h1 class="mt-3 text-lg font-semibold">Вход в AI-Chat RPG</h1>
        <p class="text-sm text-muted">Живые миры, которые реагируют на ваши слова</p>
      </div>

      <form class="space-y-3" @submit.prevent="submit">
        <label class="block text-sm">
          Email
          <input v-model="email" type="email" required autocomplete="email" class="input mt-1" />
        </label>
        <label class="block text-sm">
          Пароль
          <input v-model="password" type="password" required autocomplete="current-password" class="input mt-1" />
        </label>
        <p v-if="error" class="text-sm text-rose-400" role="alert">{{ error }}</p>
        <button type="submit" class="btn-primary w-full" :disabled="auth.loading">
          {{ auth.loading ? 'Входим…' : 'Войти' }}
        </button>
      </form>

      <p class="mt-4 text-center text-sm text-muted">
        Нет аккаунта?
        <RouterLink to="/register" class="text-accent">Создать</RouterLink>
      </p>
      <p class="mt-2 rounded-lg bg-edge/30 p-2 text-center text-xs text-muted">Демо: user@demo.local / password123</p>
    </div>
  </div>
</template>
