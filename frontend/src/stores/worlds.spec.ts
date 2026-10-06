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

  it('не затирает миры при сбое фоновой перезагрузки (TICKET-038)', async () => {
    mocks.get.mockRejectedValueOnce(new Error('429'));
    const store = useWorldsStore();
    store.items = [{ id: 1 }] as never;

    await store.load();

    expect(store.error).toBe(false);
    expect(store.items).toHaveLength(1);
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

describe('worlds store: конструктор промптов (TICKET-037)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('create/update/delete шаблона обновляют список', async () => {
    const { api } = await import('@/api/client');
    const post = api.post as unknown as ReturnType<typeof vi.fn>;
    const patch = api.patch as unknown as ReturnType<typeof vi.fn>;
    const del = api.delete as unknown as ReturnType<typeof vi.fn>;

    post.mockResolvedValueOnce({ data: { data: { id: 1, name: 'Мой' } } });
    patch.mockResolvedValueOnce({ data: { data: { id: 1, name: 'Мой+' } } });
    del.mockResolvedValueOnce({ data: null });
    mocks.get.mockResolvedValue({ data: { data: [{ id: 1, name: 'Мой' }], meta: { current_page: 1, last_page: 1, total: 1, per_page: 20 } } });

    const store = useWorldsStore();
    await store.createTemplate({ name: 'Мой' });
    expect(post).toHaveBeenCalledWith('/prompt-templates', { name: 'Мой' });

    await store.updateTemplate(1, { name: 'Мой+' });
    expect(patch).toHaveBeenCalledWith('/prompt-templates/1', { name: 'Мой+' });

    await store.deleteTemplate(1);
    expect(del).toHaveBeenCalledWith('/prompt-templates/1');
    expect(store.templates).toHaveLength(1);
  });

  it('previewTemplate возвращает рендер и бюджет', async () => {
    const { api } = await import('@/api/client');
    const post = api.post as unknown as ReturnType<typeof vi.fn>;
    post.mockResolvedValueOnce({ data: { data: { rendered: 'Ты — мастер.', tokens: 120, zone: 'ok' } } });

    const store = useWorldsStore();
    const result = await store.previewTemplate(7, { world_id: 5 });

    expect(post).toHaveBeenCalledWith('/prompt-templates/7/preview', { world_id: 5 });
    expect(result).toEqual({ rendered: 'Ты — мастер.', tokens: 120, zone: 'ok' });
  });
});
