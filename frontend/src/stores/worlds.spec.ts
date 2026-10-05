// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
}));

vi.mock('@/api/client', () => ({
  api: { get: mocks.get, post: vi.fn(), patch: vi.fn(), delete: vi.fn() },
  apiErrorMessage: () => 'ошибка',
}));

import { useWorldsStore } from '@/stores/worlds';

describe('worlds store: надёжная пагинация (TICKET-033)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('вторая страница добавляется, а не заменяет сетку', async () => {
    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 1 }], meta: { current_page: 1, last_page: 2, total: 2, per_page: 20 } },
    });
    const store = useWorldsStore();
    await store.load();

    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 2 }], meta: { current_page: 2, last_page: 2, total: 2, per_page: 20 } },
    });
    await store.load(2);

    expect(store.items.map((world) => world.id)).toEqual([1, 2]);
    expect(store.meta.current_page).toBe(2);
  });

  it('ошибка выставляет error, retry перезагружает первую страницу', async () => {
    mocks.get.mockRejectedValueOnce(new Error('network'));
    const store = useWorldsStore();
    await store.load();

    expect(store.error).toBe(true);

    mocks.get.mockResolvedValueOnce({
      data: { data: [{ id: 7 }], meta: { current_page: 1, last_page: 1, total: 1, per_page: 20 } },
    });
    await store.retry();

    expect(store.error).toBe(false);
    expect(store.items.map((world) => world.id)).toEqual([7]);
  });
});

describe('worlds store: удаление с force (TICKET-035)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('remove(force) шлёт force=1 и убирает мир из списка', async () => {
    const del = vi.fn().mockResolvedValue({ data: null });
    const { api } = await import('@/api/client');
    (api.delete as unknown as ReturnType<typeof vi.fn>) = del;

    const store = useWorldsStore();
    store.items = [{ id: 5 }] as never;

    await store.remove(5, true);

    expect(del).toHaveBeenCalledWith('/worlds/5', { params: { force: 1 } });
    expect(store.items).toHaveLength(0);
  });
});
