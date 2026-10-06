// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { PALETTES, useUiStore } from '@/stores/ui';

describe('ui store: тема, палитры и сайдбар', () => {
  beforeEach(() => {
    localStorage.clear();
    document.documentElement.className = '';
    delete document.documentElement.dataset.palette;
    setActivePinia(createPinia());
  });

  it('палитра по умолчанию — sky; applyPalette ставит data-атрибут и сохраняет', () => {
    const ui = useUiStore();

    expect(ui.palette).toBe('sky');

    ui.applyPalette();
    expect(document.documentElement.dataset.palette).toBe('sky');
    expect(localStorage.getItem('aichat.palette')).toBe('sky');
  });

  it('набор палитр содержит расширенные цвета (коричневый, жёлтый, ч/б)', () => {
    expect(PALETTES.map((p) => p.id)).toEqual([
      'sky', 'cyan', 'teal', 'emerald', 'lime', 'sunny', 'amber', 'orange', 'rose', 'cocoa', 'steel', 'mono',
    ]);
    expect(PALETTES.length).toBeGreaterThanOrEqual(10);
    expect(PALETTES.every((p) => p.label.length > 0 && p.accent.startsWith('#'))).toBe(true);
  });

  it('туториал открывается и закрывается с сохранением флага', () => {
    const ui = useUiStore();

    expect(ui.tourOpen).toBe(false);
    ui.startTour();
    expect(ui.tourOpen).toBe(true);
    ui.closeTour();
    expect(ui.tourOpen).toBe(false);
    expect(localStorage.getItem('aichat.tour.seen')).toBe('1');
  });

  it('setPalette переключает каждую палитру и персистит значение', () => {
    const ui = useUiStore();

    for (const option of PALETTES) {
      ui.setPalette(option.id);
      expect(ui.palette).toBe(option.id);
      expect(document.documentElement.dataset.palette).toBe(option.id);
      expect(localStorage.getItem('aichat.palette')).toBe(option.id);
    }
  });

  it('восстанавливает палитру и тему из localStorage, невалидные значения игнорирует', () => {
    localStorage.setItem('aichat.palette', 'emerald');
    localStorage.setItem('aichat.theme', 'dark');
    setActivePinia(createPinia());
    expect(useUiStore().palette).toBe('emerald');

    localStorage.setItem('aichat.palette', 'ultraviolet');
    localStorage.setItem('aichat.theme', 'neon');
    setActivePinia(createPinia());
    const ui = useUiStore();
    expect(ui.palette).toBe('sky');
    expect(ui.theme).not.toBe('neon');
  });

  it('setTheme/toggleTheme управляют классом dark и персистят', () => {
    const ui = useUiStore();

    ui.setTheme('dark');
    ui.applyTheme();
    expect(document.documentElement.classList.contains('dark')).toBe(true);
    expect(localStorage.getItem('aichat.theme')).toBe('dark');

    ui.toggleTheme();
    expect(ui.theme).toBe('light');
    expect(document.documentElement.classList.contains('dark')).toBe(false);
  });

  it('toggleSidebar персистит свёрнутость', () => {
    const ui = useUiStore();

    ui.toggleSidebar();
    expect(ui.sidebarCollapsed).toBe(true);
    expect(localStorage.getItem('aichat.sidebar')).toBe('collapsed');

    ui.toggleSidebar();
    expect(ui.sidebarCollapsed).toBe(false);
    expect(localStorage.getItem('aichat.sidebar')).toBe('expanded');
  });
});
