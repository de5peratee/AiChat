import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { api, clearSession, storeSession, storedToken, storedUser } from '@/api/client';
import type { AuthPayload, Entitlements, User, UserPersona } from '@/api/types';

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(storedToken());
  const user = ref<User | null>(storedUser<User>());
  const personas = ref<UserPersona[]>([]);
  const entitlements = ref<Entitlements | null>(storedUser<User>()?.entitlements ?? null);
  const loading = ref(false);

  const isAuthed = computed(() => token.value !== null);
  const isPro = computed(() => entitlements.value?.plan === 'pro');
  const defaultPersona = computed(() => personas.value.find((p) => p.is_default) ?? personas.value[0] ?? null);

  function apply(payload: AuthPayload): void {
    token.value = payload.token;
    user.value = payload.user;
    storeSession(payload.token, payload.user);
  }

  async function login(email: string, password: string): Promise<void> {
    loading.value = true;
    try {
      const { data } = await api.post<{ data: AuthPayload }>('/login', { email, password });
      apply(data.data);
      await Promise.all([fetchMe(), loadPersonas()]);
    } finally {
      loading.value = false;
    }
  }

  async function register(name: string, email: string, password: string, passwordConfirmation: string): Promise<void> {
    loading.value = true;
    try {
      const { data } = await api.post<{ data: AuthPayload }>('/register', {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      });
      apply(data.data);
    } finally {
      loading.value = false;
    }
  }

  async function fetchMe(): Promise<void> {
    const { data } = await api.get<{ data: { user: User } }>('/me');
    user.value = data.data.user;
    if (data.data.user.entitlements) entitlements.value = data.data.user.entitlements;
    if (token.value) storeSession(token.value, data.data.user);
  }

  /** Матрица прав плана: источник — auth-service. */
  async function loadEntitlements(): Promise<void> {
    const { data } = await api.get<{ data: Entitlements }>('/me/entitlements');
    entitlements.value = data.data;
  }

  /** Гейт фичи по матрице (например, providers: 'all' только на Pro). */
  function can(feature: keyof Entitlements): boolean {
    const value = entitlements.value?.[feature];
    return typeof value === 'boolean' ? value : false;
  }

  async function loadPersonas(): Promise<void> {
    const { data } = await api.get<{ data: UserPersona[] }>('/me/personas');
    personas.value = data.data;
  }

  async function createPersona(name: string, details: string): Promise<void> {
    await api.post('/me/personas', { name, details });
    await loadPersonas();
  }

  async function makeDefaultPersona(id: number): Promise<void> {
    await api.post(`/me/personas/${id}/make-default`);
    await loadPersonas();
  }

  async function deletePersona(id: number): Promise<void> {
    await api.delete(`/me/personas/${id}`);
    await loadPersonas();
  }

  async function updateProfile(payload: { name?: string; avatar_url?: string | null }): Promise<void> {
    const { data } = await api.patch<{ data: { user: User } }>('/me', payload);
    user.value = data.data.user;
    if (token.value) storeSession(token.value, data.data.user);
  }

  async function confirmAge(): Promise<void> {
    const { data } = await api.patch<{ data: { user: User } }>('/me', { age_confirmed: true });
    user.value = data.data.user;
    if (token.value) storeSession(token.value, data.data.user);
  }

  function logout(): void {
    void api.post('/logout').catch(() => undefined);
    clear();
  }

  function clear(): void {
    token.value = null;
    user.value = null;
    personas.value = [];
    entitlements.value = null;
    loading.value = false;
    clearSession();
    // Закрываем realtime-соединение предыдущего пользователя (dynamic import — без циклической зависимости).
    void import('@/stores/realtime').then(({ useRealtimeStore }) => useRealtimeStore().disconnect());
  }

  return {
    token, user, personas, entitlements, loading, isAuthed, isPro, defaultPersona,
    login, register, fetchMe, loadPersonas, createPersona, makeDefaultPersona, deletePersona, confirmAge, updateProfile, logout, clear,
    loadEntitlements, can,
  };
});
