/**
 * Человекочитаемое объяснение ошибки генерации вместо сырого текста провайдера
 * (например, "LLM circuit breaker is open."). DESIGN.md: ошибка = понятный текст + повтор.
 */
export function friendlyGenerationError(raw?: string | null): string {
  const message = (raw ?? '').toLowerCase();

  if (message === '') {
    return 'Не получилось сгенерировать ответ. Попробуйте ещё раз.';
  }
  if (message.includes('circuit')) {
    return 'Модель ненадолго перегружена — попробуйте ещё раз через минуту.';
  }
  if (message.includes('429') || message.includes('too many') || message.includes('rate limit')) {
    return 'Слишком много запросов подряд — сделайте паузу и повторите.';
  }
  if (message.includes('timeout') || message.includes('timed out') || message.includes('curl error 28')) {
    return 'Модель не ответила вовремя. Попробуйте ещё раз.';
  }
  if (message.includes('401') || message.includes('403') || message.includes('unauthor')) {
    return 'Нет доступа к выбранной модели — проверьте настройки провайдера.';
  }
  if (message.includes('stream_failed') || message.includes('network') || message.includes('failed to fetch')) {
    return 'Связь прервалась. Попробуйте ещё раз.';
  }

  return 'Не получилось сгенерировать ответ. Попробуйте ещё раз.';
}
