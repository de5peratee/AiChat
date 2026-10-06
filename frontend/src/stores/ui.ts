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

/** Визуальный стиль реплик чата (TICKET-103). */
export type ChatStyle = 'classic' | 'glass' | 'minimal';

/** Пользовательские настройки микрофона (TICKET-104). */
export interface VoiceSettings {
  deviceId: string;
  lang: string;
  autoStop: boolean;
}

export type PaletteName =
  | 'sky'
  | 'cyan'
  | 'teal'
  | 'emerald'
  | 'lime'
  | 'sunny'
  | 'amber'
  | 'orange'
  | 'rose'
  | 'cocoa'
  | 'steel'
  | 'mono';

export interface PaletteOption {
  id: PaletteName;
  label: string;
  /** Цвета только для свотча в UI — сами токены живут в main.css ([data-palette]) */
  accent: string;
  accent2: string;
}

export const PALETTES: PaletteOption[] = [
  { id: 'sky', label: 'Небесная', accent: '#2563eb', accent2: '#0ea5e9' },
  { id: 'cyan', label: 'Ледяная', accent: '#0891b2', accent2: '#06b6d4' },
  { id: 'teal', label: 'Бирюзовая', accent: '#0d9488', accent2: '#14b8a6' },
  { id: 'emerald', label: 'Изумрудная', accent: '#059669', accent2: '#14b8a6' },
  { id: 'lime', label: 'Лаймовая', accent: '#65a30d', accent2: '#84cc16' },
  { id: 'sunny', label: 'Солнечная', accent: '#ca8a04', accent2: '#facc15' },
  { id: 'amber', label: 'Янтарная', accent: '#d97706', accent2: '#f59e0b' },
  { id: 'orange', label: 'Апельсиновая', accent: '#ea580c', accent2: '#f97316' },
  { id: 'rose', label: 'Розовая', accent: '#e11d48', accent2: '#f43f5e' },
  { id: 'cocoa', label: 'Кофейная', accent: '#92400e', accent2: '#b45309' },
  { id: 'steel', label: 'Стальная', accent: '#475569', accent2: '#64748b' },
  { id: 'mono', label: 'Чёрно-белая', accent: '#171717', accent2: '#737373' },
];

const THEME_KEY = 'aichat.theme';
const PALETTE_KEY = 'aichat.palette';
const SIDEBAR_KEY = 'aichat.sidebar';
const MODEL_KEY = 'aichat.model';
const CHAT_STYLE_KEY = 'aichat.chatStyle';
const VOICE_KEY = 'aichat.voice';

function isPalette(value: string | null): value is PaletteName {
  return PALETTES.some((p) => p.id === value);
}

function isTheme(value: string | null): value is ThemeMode {
  return value === 'light' || value === 'dark';
}

function isChatStyle(value: string | null): value is ChatStyle {
  return value === 'classic' || value === 'glass' || value === 'minimal';
}

function readVoiceSettings(): VoiceSettings {
  const fallback: VoiceSettings = { deviceId: '', lang: 'ru-RU', autoStop: false };
  try {
    const raw = localStorage.getItem(VOICE_KEY);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw) as Partial<VoiceSettings>;
    return {
      deviceId: typeof parsed.deviceId === 'string' ? parsed.deviceId : '',
      lang: typeof parsed.lang === 'string' && parsed.lang !== '' ? parsed.lang : 'ru-RU',
      autoStop: parsed.autoStop === true,
    };
  } catch {
    return fallback;
  }
}

export const useUiStore = defineStore('ui', () => {
  // Бело-glass тема по умолчанию (см. tickets/frontend/DESIGN.md)
  const storedTheme = localStorage.getItem(THEME_KEY);
  const storedPalette = localStorage.getItem(PALETTE_KEY);
  const theme = ref<ThemeMode>(isTheme(storedTheme) ? storedTheme : 'light');
  const palette = ref<PaletteName>(isPalette(storedPalette) ? storedPalette : 'sky');
  const sidebarCollapsed = ref(localStorage.getItem(SIDEBAR_KEY) === 'collapsed');
  const mobileSidebarOpen = ref(false);
  const commandPaletteOpen = ref(false);
  const tourOpen = ref(false);
  const toasts = ref<Toast[]>([]);
  const ageGateOpen = ref(false);
  /** Модель ИИ по умолчанию (выбирается в настройках, применяется к новым чатам). */
  const defaultModel = ref<string>(localStorage.getItem(MODEL_KEY) ?? '');
  const storedChatStyle = localStorage.getItem(CHAT_STYLE_KEY);
  const chatStyle = ref<ChatStyle>(isChatStyle(storedChatStyle) ? storedChatStyle : 'classic');
  const voice = ref<VoiceSettings>(readVoiceSettings());
  let ageGateRetry: (() => Promise<void>) | null = null;
  let toastSeq = 0;

  function applyTheme(): void {
    document.documentElement.classList.toggle('dark', theme.value === 'dark');
    localStorage.setItem(THEME_KEY, theme.value);
  }

  function setTheme(value: ThemeMode): void {
    theme.value = value;
    applyTheme();
  }

  function toggleTheme(): void {
    setTheme(theme.value === 'dark' ? 'light' : 'dark');
  }

  function applyPalette(): void {
    document.documentElement.dataset.palette = palette.value;
    localStorage.setItem(PALETTE_KEY, palette.value);
  }

  function setPalette(value: PaletteName): void {
    palette.value = value;
    applyPalette();
  }

  function setDefaultModel(value: string): void {
    defaultModel.value = value;
    localStorage.setItem(MODEL_KEY, value);
  }

  function setChatStyle(value: ChatStyle): void {
    chatStyle.value = value;
    localStorage.setItem(CHAT_STYLE_KEY, value);
  }

  function setVoiceSettings(partial: Partial<VoiceSettings>): void {
    voice.value = { ...voice.value, ...partial };
    localStorage.setItem(VOICE_KEY, JSON.stringify(voice.value));
  }

  function toggleSidebar(): void {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    localStorage.setItem(SIDEBAR_KEY, sidebarCollapsed.value ? 'collapsed' : 'expanded');
  }

  /** Обучающий тур по интерфейсу (кнопка в настройках, подсветка элементов). */
  function startTour(): void {
    mobileSidebarOpen.value = false;
    commandPaletteOpen.value = false;
    tourOpen.value = true;
  }

  function closeTour(): void {
    tourOpen.value = false;
    localStorage.setItem('aichat.tour.seen', '1');
  }

  function toast(message: string, kind: ToastKind = 'info'): void {
    const id = ++toastSeq;
    toasts.value.push({ id, kind, message });
    window.setTimeout(() => dismissToast(id), 4500);
  }

  function dismissToast(id: number): void {
    toasts.value = toasts.value.filter((t) => t.id !== id);
  }

  /** NSFW-gate: после подтверждения автоматически повторяем действие. */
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
    theme, palette, sidebarCollapsed, mobileSidebarOpen, commandPaletteOpen, tourOpen, toasts, ageGateOpen, defaultModel,
    chatStyle, voice,
    applyTheme, setTheme, toggleTheme, applyPalette, setPalette, setDefaultModel, toggleSidebar, startTour, closeTour,
    setChatStyle, setVoiceSettings,
    toast, dismissToast, openAgeGate, acceptAgeGate, declineAgeGate,
  };
});
