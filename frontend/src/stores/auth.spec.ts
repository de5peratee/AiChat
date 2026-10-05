// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';

const mocks = vi.hoisted(() => ({
  get: vi.fn(),
  post: vi.fn(),
  patch: vi.fn(),
  del: vi.fn(),
  storeSession: vi.fn(),
  clearSession: vi.fn(),
}));

vi.mock('@/api/client', () => ({
  api: { get: mocks.get, post: mocks.post, patch: mocks.patch, delete: mocks.del },
  storedToken: () => null,
  storedUser: () => null,
  storeSession: mocks.storeSession,
  clearSession: mocks.clearSession,
  apiErrorMessage: () => 'ошибка',
}));

import { useAuthStore } from '@/stores/auth';
import type { User } from '@/api/types';

const user: User = {
  id: 1,
  name: 'Старое имя',
  email: 'user@demo.local',
  avatar_url: null,
  plan: 'free',
  age_confirmed: false,
  is_admin: false,
};

describe('auth store: обновление профиля (PATCH /me)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.clearAllMocks();
  });

  it('updateProfile обновляет стор и localStorage — имя меняется сразу и не теряется', async () => {
    mocks.patch.mockResolvedValue({ data: { data: { user: { ...user, name: 'Новое имя' } } } });
    const auth = useAuthStore();
    auth.token = 'token-1';
    auth.user = user;

    await auth.updateProfile({ name: 'Новое имя' });

    expect(mocks.patch).toHaveBeenCalledWith('/me', { name: 'Новое имя' });
    expect(auth.user?.name).toBe('Новое имя');
    expect(mocks.storeSession).toHaveBeenCalledWith('token-1', expect.objectContaining({ name: 'Новое имя' }));
  });

  it('updateProfile отправляет avatar_url: null при очистке аватара', async () => {
    mocks.patch.mockResolvedValue({ data: { data: { user } } });
    const auth = useAuthStore();
    auth.token = 'token-1';
    auth.user = { ...user, avatar_url: 'https://example.com/a.png' };

    await auth.updateProfile({ name: 'Старое имя', avatar_url: null });

    expect(mocks.patch).toHaveBeenCalledWith('/me', { name: 'Старое имя', avatar_url: null });
  });

  it('ошибка PATCH не портит профиль и пробрасывается наверх', async () => {
    const failure = new Error('422');
    mocks.patch.mockRejectedValue(failure);
    const auth = useAuthStore();
    auth.user = user;

    await expect(auth.updateProfile({ name: 'x' })).rejects.toBe(failure);
    expect(auth.user?.name).toBe('Старое имя');
    expect(mocks.storeSession).not.toHaveBeenCalled();
  });
});
