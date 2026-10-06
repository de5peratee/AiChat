import { describe, expect, it } from 'vitest';
import { applyOrder, reorderIds } from '@/lib/sidebarOrder';

describe('sidebarOrder: applyOrder', () => {
  const items = [{ id: 1 }, { id: 2 }, { id: 3 }, { id: 4 }];

  it('без сохранённого порядка отдаёт исходный список', () => {
    expect(applyOrder(items, []).map((i) => i.id)).toEqual([1, 2, 3, 4]);
  });

  it('применяет порядок и дописывает новые элементы в конец', () => {
    expect(applyOrder(items, [3, 1]).map((i) => i.id)).toEqual([3, 1, 2, 4]);
  });

  it('игнорирует удалённые id', () => {
    expect(applyOrder(items, [99, 4, 2]).map((i) => i.id)).toEqual([4, 2, 1, 3]);
  });
});

describe('sidebarOrder: reorderIds', () => {
  it('переносит перетаскиваемый элемент на место цели', () => {
    expect(reorderIds([1, 2, 3, 4], 4, 2)).toEqual([1, 4, 2, 3]);
    expect(reorderIds([1, 2, 3, 4], 1, 3)).toEqual([2, 3, 1, 4]);
  });

  it('не меняет список при неизвестных id или равенстве', () => {
    expect(reorderIds([1, 2, 3], 2, 2)).toEqual([1, 2, 3]);
    expect(reorderIds([1, 2, 3], 9, 1)).toEqual([1, 2, 3]);
  });
});
