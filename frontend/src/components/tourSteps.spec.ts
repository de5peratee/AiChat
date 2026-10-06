import { describe, expect, it } from 'vitest';
import { buildTourSteps } from '@/components/tourSteps';

describe('tourSteps: сценарий туториала', () => {
  it('ведёт от главной через создание мира к чату и настройкам', () => {
    const steps = buildTourSteps(42);

    expect(steps.length).toBeGreaterThanOrEqual(12);
    expect(steps.every((s) => s.title.length > 0 && s.text.length > 0)).toBe(true);
    expect(steps.some((s) => s.path === '/worlds' && s.selector.includes('create-world'))).toBe(true);
    expect(steps.some((s) => s.path?.startsWith('/worlds/new') && s.selector.includes('wizard-submit'))).toBe(true);
    expect(steps.some((s) => s.path?.startsWith('/worlds/new') && s.selector.includes('wizard-lore'))).toBe(true);
    expect(steps.some((s) => s.path === '/chat/42' && s.selector.includes('composer'))).toBe(true);
    expect(steps.some((s) => s.path === '/chat/42' && s.selector.includes('message-actions'))).toBe(true);
    expect(steps.some((s) => s.path?.startsWith('/settings') && s.selector.includes('palette'))).toBe(true);
  });

  it('без активного чата не ведёт в /chat и объясняет, как начать', () => {
    const steps = buildTourSteps(null);

    expect(steps.some((s) => s.path?.startsWith('/chat/'))).toBe(false);
    expect(steps.some((s) => s.text.includes('Создайте чат'))).toBe(true);
  });

  it('все селекторы — якоря data-tour или пустые (центрированный шаг)', () => {
    for (const step of buildTourSteps(1)) {
      if (step.selector) {
        expect(step.selector.startsWith('[data-tour=')).toBe(true);
      }
    }
  });
});
