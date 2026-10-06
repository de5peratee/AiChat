import { describe, expect, it } from 'vitest';
import { modelHint, modelLabel } from '@/lib/modelCatalog';

describe('modelCatalog', () => {
  it('даёт читаемое имя и преимущество для пресетов', () => {
    expect(modelLabel('thedrummer/cydonia-24b-v4.1')).toBe('Cydonia 24B');
    expect(modelHint('thedrummer/cydonia-24b-v4.1')).toContain('131K');
    expect(modelLabel('sao10k/l3.3-euryale-70b')).toBe('Euryale 70B');
  });

  it('для неизвестных моделей не раскрывает провайдера/вендора', () => {
    expect(modelLabel('someorg/awesome-model-7b')).toBe('awesome-model-7b');
    expect(modelHint('someorg/awesome-model-7b')).toBeUndefined();
  });
});
