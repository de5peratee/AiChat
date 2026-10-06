export interface Orderable {
  id: number;
}

/**
 * Возвращает элементы в сохранённом порядке: сначала те, что есть в `order`
 * (в его последовательности), затем новые — в исходном порядке.
 * Так закрепления/новые/удалённые не ломают пользовательский порядок.
 */
export function applyOrder<T extends Orderable>(items: T[], order: number[]): T[] {
  if (order.length === 0) return items;
  const rank = new Map<number, number>();
  order.forEach((id, index) => rank.set(id, index));

  return [...items]
    .map((item, index) => ({ item, index }))
    .sort((a, b) => {
      const ra = rank.get(a.item.id);
      const rb = rank.get(b.item.id);
      if (ra === undefined && rb === undefined) return a.index - b.index;
      if (ra === undefined) return 1;
      if (rb === undefined) return -1;
      return ra - rb;
    })
    .map(({ item }) => item);
}

/**
 * Итоговый порядок после перетаскивания: перемещает `draggedId` на место `targetId`.
 * Возвращает новый массив id (по текущему визуальному списку).
 */
export function reorderIds(currentIds: number[], draggedId: number, targetId: number): number[] {
  const from = currentIds.indexOf(draggedId);
  const to = currentIds.indexOf(targetId);
  if (from === -1 || to === -1 || from === to) return currentIds;
  const next = [...currentIds];
  next.splice(from, 1);
  next.splice(to, 0, draggedId);
  return next;
}
