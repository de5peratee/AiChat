import axios, { AxiosError, type AxiosInstance } from 'axios';

export const API_BASE = import.meta.env.VITE_API_URL ?? 'http://localhost:8080';

export const api: AxiosInstance = axios.create({
  baseURL: `${API_BASE}/api/v1`,
  headers: { Accept: 'application/json' },
  timeout: 15000,
});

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
  (error: AxiosError) => {
    if (error.response?.status === 401) unauthorizedHandler?.();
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

export function apiErrorMessage(error: unknown): string {
  if (error instanceof AxiosError) {
    const data = error.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined;
    if (data?.errors) {
      const first = Object.values(data.errors)[0];
      if (first?.[0]) return first[0];
    }
    if (data?.message) return data.message;
    if (error.code === 'ECONNABORTED') return 'Сервер не ответил вовремя — попробуйте ещё раз.';
    if (!error.response) return 'Нет связи с сервером. Проверьте сеть.';
  }
  return 'Что-то пошло не так. Попробуйте ещё раз.';
}
