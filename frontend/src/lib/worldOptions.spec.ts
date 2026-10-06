import { describe, expect, it } from 'vitest';
import { isValidTag, normalizeTag } from '@/lib/worldOptions';

describe('worldOptions: нормализация тегов (TICKET-040)', () => {
  it('приводит ввод к kebab-регистру', () => {
    expect(normalizeTag('  Dark Fantasy ')).toBe('dark-fantasy');
    expect(normalizeTag('Enemies_to_Lovers')).toBe('enemies-to-lovers');
    expect(normalizeTag('cozy   mystery')).toBe('cozy-mystery');
    expect(normalizeTag('!!!')).toBe('');
    expect(normalizeTag('--dark--')).toBe('dark');
  });

  it('валидирует только латиницу, цифры и дефис', () => {
    expect(isValidTag('dark-fantasy')).toBe(true);
    expect(isValidTag('cyberpunk2077')).toBe(true);
    expect(isValidTag('Плохой')).toBe(false);
    expect(isValidTag('with space')).toBe(false);
    expect(isValidTag('a'.repeat(41))).toBe(false);
  });
});
