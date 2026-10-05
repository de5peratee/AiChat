<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { apiErrorMessage } from '@/api/client';

const auth = useAuthStore();
const router = useRouter();

const name = ref('');
const email = ref('');
const password = ref('');
const confirmation = ref('');
const error = ref('');

async function submit(): Promise<void> {
  error.value = '';
  try {
    await auth.register(name.value, email.value, password.value, confirmation.value);
    await auth.login(email.value, password.value);
    await router.push('/worlds');
  } catch (e) {
    error.value = apiErrorMessage(e);
  }
}
</script>

<template>
  <div class="grid min-h-full place-items-center p-4">
    <div class="card w-full max-w-sm p-6">
      <h1 class="text-lg font-semibold">Создать аккаунт</h1>
      <p class="text-sm text-muted">3 бесплатных мира и 50 сообщений в день — без карты.</p>

      <form class="mt-4 space-y-3" @submit.prevent="submit">
        <label class="block text-sm">Имя <input v-model="name" required minlength="2" class="input mt-1" autocomplete="name" /></label>
        <label class="block text-sm">Email <input v-model="email" type="email" required class="input mt-1" autocomplete="email" /></label>
        <label class="block text-sm">Пароль <input v-model="password" type="password" required minlength="8" class="input mt-1" autocomplete="new-password" /></label>
        <label class="block text-sm">Повторите пароль <input v-model="confirmation" type="password" required class="input mt-1" autocomplete="new-password" /></label>
        <p v-if="error" class="text-sm text-rose-400" role="alert">{{ error }}</p>
        <button type="submit" class="btn-primary w-full" :disabled="auth.loading">
          {{ auth.loading ? 'Создаём…' : 'Зарегистрироваться' }}
        </button>
      </form>

      <p class="mt-4 text-center text-sm text-muted">
        Уже есть аккаунт?
        <RouterLink to="/login" class="text-accent">Войти</RouterLink>
      </p>
    </div>
  </div>
</template>
