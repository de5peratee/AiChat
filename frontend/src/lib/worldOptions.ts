import type { WorldGenre } from '@/api/types';

export interface Option<T extends string> {
  value: T;
  label: string;
}

/** Единый список жанров — используется визардом, сеткой и редактированием. */
export const GENRE_OPTIONS: Array<Option<WorldGenre>> = [
  { value: 'fantasy', label: 'Фэнтези' },
  { value: 'scifi', label: 'Sci-Fi' },
  { value: 'cyberpunk', label: 'Киберпанк' },
  { value: 'horror', label: 'Хоррор' },
  { value: 'romance', label: 'Романтика' },
  { value: 'history', label: 'История' },
  { value: 'custom', label: 'Другое' },
];

/** Тон задаётся селектом, а не свободным вводом (TICKET-040). */
export const TONE_OPTIONS: Array<Option<string>> = [
  { value: 'epic', label: 'Эпичный' },
  { value: 'dark', label: 'Тёмный' },
  { value: 'light', label: 'Светлый' },
  { value: 'cozy', label: 'Уютный' },
  { value: 'mysterious', label: 'Загадочный' },
  { value: 'humorous', label: 'С иронией' },
  { value: 'romantic', label: 'Романтичный' },
  { value: 'tense', label: 'Напряжённый' },
];

export const VISIBILITY_OPTIONS: Array<Option<'private' | 'public' | 'unlisted'>> = [
  { value: 'private', label: 'Приватный — только для меня' },
  { value: 'unlisted', label: 'По ссылке' },
  { value: 'public', label: 'Публичный — в каталоге' },
];

export const TAG_SUGGESTIONS = [
  'dark-fantasy',
  'cyberpunk',
  'cozy-mystery',
  'enemies-to-lovers',
  'post-apocalypse',
  'magic',
  'detective',
  'slice-of-life',
  'slow-burn',
  'survival',
];

const TAG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;

/** Приводит произвольный ввод к валидному kebab-тегу. */
export function normalizeTag(raw: string): string {
  return raw
    .trim()
    .toLowerCase()
    .replace(/[_\s]+/g, '-')
    .replace(/[^a-z0-9-]/g, '')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '');
}

export function isValidTag(tag: string): boolean {
  return TAG_PATTERN.test(tag) && tag.length <= 40;
}
