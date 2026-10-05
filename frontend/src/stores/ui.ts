import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { defineStore } from 'pinia';

export type ToastKind = 'info' | 'success' | 'error';

export interface Toast {
  id: number;
  kind: ToastKind;
  message: string;
}

export type ThemeMode = 'dark' | 'light';

const THEME_KEY = 'aichat.theme';

export const useUiStore = defineStore('ui', () => {
  // Бело-glass тема по умолчанию (см. tickets/frontend/DESIGN.md)
  const theme = ref<ThemeMode>((localStorage.getItem(THEME_KEY) as ThemeMode | null) ?? 'light');
  const sidebarCollapsed = ref(localStorage.getItem('aichat.sidebar') === 'collapsed');
  const mobileSidebarOpen = ref(false);
  const commandPaletteOpen = ref(false);
  const toasts = ref<Toast[]>([]);
  const ageGateOpen = ref(false);
  let ageGateRetry: (() => Promise<void>) | null = null;
  let toastSeq = 0;

  function applyTheme(): void {
    document.documentElement.classList.toggle('dark', theme.value === 'dark');
    localStorage.setItem(THEME_KEY, theme.value);
  }

  function toggleTheme(): void {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
    applyTheme();
  }

  function toggleSidebar(): void {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    localStorage.setItem('aichat.sidebar', sidebarCollapsed.value ? 'collapsed' : 'expanded');
  }

  function toast(message: string, kind: ToastKind = 'info'): void {
    const id = ++toastSeq;
    toasts.value.push({ id, kind, message });
    window.setTimeout(() => dismissToast(id), 4500);
  }

  function dismissToast(id: number): void {
    toasts.value = toasts.value.filter((t) => t.id !== id);
  }

  /** NSFW-gate (TICKET-023): после подтверждения автоматически повторяем действие. */
  function openAgeGate(retry: () => Promise<void>): void {
    ageGateRetry = retry;
    ageGateOpen.value = true;
  }

  async function acceptAgeGate(): Promise<void> {
    await useAuthStore().confirmAge();
    ageGateOpen.value = false;
    const retry = ageGateRetry;
    ageGateRetry = null;
    if (retry) await retry();
  }

  function declineAgeGate(): void {
    ageGateOpen.value = false;
    ageGateRetry = null;
  }

  return {
    theme, sidebarCollapsed, mobileSidebarOpen, commandPaletteOpen, toasts, ageGateOpen,
    applyTheme, toggleTheme, toggleSidebar, toast, dismissToast,
    openAgeGate, acceptAgeGate, declineAgeGate,
  };
});
