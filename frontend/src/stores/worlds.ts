import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';
import { api, apiErrorMessage } from '@/api/client';
import type { Location, LoreEntry, Paginated, Persona, PromptTemplate, World, WorldGenre } from '@/api/types';

export interface WorldFilters {
  genre: WorldGenre | '';
  tag: string;
  search: string;
}

export const useWorldsStore = defineStore('worlds', () => {
  const items = ref<World[]>([]);
  const meta = reactive({ current_page: 1, last_page: 1, total: 0, per_page: 20 });
  const loading = ref(false);
  const error = ref(false);
  const errorMessage = ref('');
  const filters = reactive<WorldFilters>({ genre: '', tag: '', search: '' });

  const current = ref<World | null>(null);
  const personas = ref<Persona[]>([]);
  const locations = ref<Location[]>([]);
  const lore = ref<LoreEntry[]>([]);
  const templates = ref<PromptTemplate[]>([]);

  async function load(page = 1): Promise<void> {
    loading.value = true;
    if (page === 1) error.value = false;
    try {
      const { data } = await api.get<Paginated<World>>('/worlds', {
        params: {
          page,
          per_page: 20,
          genre: filters.genre || undefined,
          tag: filters.tag || undefined,
          search: filters.search || undefined,
        },
      });
      // Страницы 2+ добавляем — «Показать ещё» больше не затирает сетку
      items.value = page > 1 ? [...items.value, ...data.data] : data.data;
      Object.assign(meta, data.meta);
      error.value = false;
      errorMessage.value = '';
    } catch (err) {
      // не теряем уже загруженные миры из-за разового сбоя.
      if (!items.value.length) {
        error.value = true;
        errorMessage.value = apiErrorMessage(err);
      }
    } finally {
      loading.value = false;
    }
  }

  async function retry(): Promise<void> {
    await load(1);
  }

  /** Публичные миры автора для страницы профиля (не трогает каталог в `items`). */
  async function listByOwner(ownerId: number): Promise<World[]> {
    const { data } = await api.get<Paginated<World>>('/worlds', {
      params: { owner_id: ownerId, per_page: 50 },
    });
    return data.data;
  }

  async function open(id: number): Promise<World> {
    const { data } = await api.get<{ data: World }>(`/worlds/${id}`);
    current.value = data.data;
    return data.data;
  }

  async function loadPersonas(worldId: number): Promise<void> {
    const { data } = await api.get<{ data: Persona[] }>(`/worlds/${worldId}/personas`);
    personas.value = data.data;
  }

  async function loadLocations(worldId: number): Promise<void> {
    const { data } = await api.get<{ data: Location[] }>(`/worlds/${worldId}/locations`);
    locations.value = data.data;
  }

  async function loadLore(worldId: number): Promise<void> {
    const { data } = await api.get<{ data: LoreEntry[] }>(`/worlds/${worldId}/lore`);
    lore.value = data.data;
  }

  async function loadTemplates(): Promise<void> {
    const { data } = await api.get<{ data: PromptTemplate[] }>('/prompt-templates');
    templates.value = data.data;
  }

  async function createTemplate(payload: Partial<PromptTemplate>): Promise<PromptTemplate> {
    const { data } = await api.post<{ data: PromptTemplate }>('/prompt-templates', payload);
    await loadTemplates();
    return data.data;
  }

  async function updateTemplate(id: number, payload: Partial<PromptTemplate>): Promise<PromptTemplate> {
    const { data } = await api.patch<{ data: PromptTemplate }>(`/prompt-templates/${id}`, payload);
    await loadTemplates();
    return data.data;
  }

  async function deleteTemplate(id: number): Promise<void> {
    await api.delete(`/prompt-templates/${id}`);
    await loadTemplates();
  }

  /** Превью рендера шаблона: мир/персона/локация + бюджет токенов. */
  async function previewTemplate(
    id: number,
    payload: { world_id: number; persona_id?: number | null; location_id?: number | null },
  ): Promise<{ rendered: string; tokens: number; zone: string }> {
    const { data } = await api.post<{ data: { rendered: string; tokens: number; zone: string } }>(
      `/prompt-templates/${id}/preview`,
      payload,
    );
    return data.data;
  }

  async function create(payload: Partial<World>): Promise<World> {
    const { data } = await api.post<{ data: World }>('/worlds', payload);
    return data.data;
  }

  async function update(id: number, payload: Partial<World>): Promise<World> {
    const { data } = await api.patch<{ data: World }>(`/worlds/${id}`, payload);
    current.value = data.data;
    return data.data;
  }

  async function remove(id: number, force = false): Promise<void> {
    await api.delete(`/worlds/${id}`, { params: force ? { force: 1 } : {} });
    items.value = items.value.filter((w) => w.id !== id);
  }

  async function fork(id: number, shareToken?: string): Promise<World> {
    const { data } = await api.post<{ data: World }>(`/worlds/${id}/fork`, shareToken ? { share_token: shareToken } : {});
    return data.data;
  }

  async function share(id: number, permission: 'view' | 'fork'): Promise<{ token: string; url: string }> {
    const { data } = await api.post<{ data: { token: string; url: string } }>(`/worlds/${id}/share`, { permission });
    return data.data;
  }

  async function revokeShare(id: number): Promise<void> {
    await api.delete(`/worlds/${id}/share`);
  }

  /** Композитный flow визарда: мир → персона → локации → лор-записи. */
  async function createPersona(worldId: number, payload: Record<string, unknown>): Promise<Persona> {
    const { data } = await api.post<{ data: Persona }>(`/worlds/${worldId}/personas`, payload);
    return data.data;
  }

  async function createLocation(worldId: number, payload: Record<string, unknown>): Promise<Location> {
    const { data } = await api.post<{ data: Location }>(`/worlds/${worldId}/locations`, payload);
    return data.data;
  }

  async function createLore(worldId: number, payload: Record<string, unknown>): Promise<LoreEntry> {
    const { data } = await api.post<{ data: LoreEntry }>(`/worlds/${worldId}/lore`, payload);
    return data.data;
  }

  return {
    error, errorMessage, retry,
    createTemplate, updateTemplate, deleteTemplate, previewTemplate,
    items, meta, loading, filters, current, personas, locations, lore, templates,
    load, listByOwner, open, loadPersonas, loadLocations, loadLore, loadTemplates,
    create, update, remove, fork, share, revokeShare, createPersona, createLocation, createLore,
  };
});
