/**
 * Человекочитаемый каталог моделей: название для селекта + краткое преимущество.
 * Провайдер не раскрываем (это внутренняя деталь) — только модель и её сильная сторона.
 */
export interface ModelInfo {
  label: string;
  hint: string;
}

const CATALOG: Record<string, ModelInfo> = {
  // Пресеты OpenRouter (RP/NSFW, cheap-first)
  'thedrummer/cydonia-24b-v4.1': { label: 'Cydonia 24B', hint: 'Дёшево · 131K · ролевая/NSFW' },
  'cognitivecomputations/dolphin-mistral-24b-venice-edition': { label: 'Venice Uncensored 24B', hint: 'Самый дешёвый вход · 128K · NSFW' },
  'thedrummer/unslopnemo-12b': { label: 'UnslopNemo 12B', hint: 'Дёшево · 1M контекст · ролевая' },
  'sao10k/l3.3-euryale-70b': { label: 'Euryale 70B', hint: 'Топ качество ролевой · 131K' },
  // Универсальные / прочие
  'fake-model': { label: 'Демо-модель', hint: 'Локальная заглушка (dev)' },
  'openai/gpt-4o-mini': { label: 'GPT-4o mini', hint: 'Быстрая · универсальная' },
  'openai/gpt-4o': { label: 'GPT-4o', hint: 'Умная · универсальная' },
  'anthropic/claude-3.5-sonnet': { label: 'Claude 3.5 Sonnet', hint: 'Сильная · универсальная' },
  'google/gemini-flash-1.5': { label: 'Gemini Flash 1.5', hint: 'Быстрая · дешёвая' },
  'mistralai/mistral-nemo': { label: 'Mistral Nemo', hint: 'Очень дешёвая · 131K' },
  'deepseek-v4-flash': { label: 'DeepSeek V4 Flash', hint: 'Быстрая · дешёвая' },
  'glm-5': { label: 'GLM-5', hint: 'Умная · универсальная' },
  'kimi-k2.5': { label: 'Kimi K2.5', hint: 'Длинный контекст' },
  'mimo-v2.5-free': { label: 'MiMo V2.5', hint: 'Бесплатная' },
};

/** Название модели без вендорного префикса (провайдер не раскрываем). */
function prettify(id: string): string {
  return id.includes('/') ? id.slice(id.lastIndexOf('/') + 1) : id;
}

export function modelLabel(id: string): string {
  return CATALOG[id]?.label ?? prettify(id);
}

export function modelHint(id: string): string | undefined {
  return CATALOG[id]?.hint;
}
