import axios, { AxiosError, type AxiosInstance, type InternalAxiosRequestConfig } from 'axios';

export const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8080';

export const api: AxiosInstance = axios.create({
  baseURL: `${API_BASE}/api/v1`,
  headers: { Accept: 'application/json' },
  timeout: 15000,
});

interface RetriableConfig extends InternalAxiosRequestConfig {
  _retried?: boolean;
}

const TOKEN_KEY = 'aichat.token';
const USER_KEY = 'aichat.user';

export function storedToken(): string | null {
  return localStorage.getItem(TOKEN_KEY);
}

export function storeSession(token: string, user: unknown): void {
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function storedUser<T>(): T | null {
  const raw = localStorage.getItem(USER_KEY);
  if (!raw) return null;
  try {
    return JSON.parse(raw) as T;
  } catch {
    return null;
  }
}

export function clearSession(): void {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

let unauthorizedHandler: (() => void) | null = null;

export function onUnauthorized(handler: () => void): void {
  unauthorizedHandler = handler;
}

api.interceptors.request.use((config) => {
  const token = storedToken();
  if (token) config.headers.Authorization = `Bearer ${token}`;
  config.headers['X-Request-Id'] = crypto.randomUUID();
  return config;
});

api.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    if (error.response?.status === 401) unauthorizedHandler?.();

    // TICKET-038: единичный ретрай для идемпотентных GET при сетевом сбое/5xx,
    // чтобы мимолётный блип не превращался в «ничего не загрузилось».
    const config = error.config as RetriableConfig | undefined;
    const status = error.response?.status;
    const transient = !error.response || (status !== undefined && status >= 500);
    const isGet = (config?.method ?? 'get').toLowerCase() === 'get';

    if (config && isGet && transient && !config._retried) {
      config._retried = true;
      await new Promise((resolve) => window.setTimeout(resolve, 700));
      return api.request(config);
    }

    return Promise.reject(error);
  },
);

export function errorCode(error: unknown): string | null {
  if (error instanceof AxiosError) {
    const data = error.response?.data as { code?: string } | undefined;
    return data?.code ?? null;
  }
  return null;
}

export function isRateLimited(error: unknown): boolean {
  return error instanceof AxiosError && error.response?.status === 429;
}

export function apiErrorMessage(error: unknown): string {
  if (error instanceof AxiosError) {
    const data = error.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined;
    if (data?.errors) {
      const first = Object.values(data.errors)[0];
      if (first?.[0]) return first[0];
    }
    if (data?.message) return data.message;
    if (error.code === 'ECONNABORTED') return 'Сервер не ответил вовремя — попробуйте ещё раз.';
    if (error.response?.status === 429) return 'Слишком много запросов. Подождите минуту и повторите.';
    if (!error.response) return 'Нет связи с сервером. Проверьте сеть.';
  }
  return 'Что-то пошло не так. Попробуйте ещё раз.';
}
