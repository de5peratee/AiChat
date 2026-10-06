import { createApp, h, nextTick } from 'vue';
import { describe, expect, it } from 'vitest';
import UiSelect from '@/components/UiSelect.vue';

const options = [
  { value: 'fantasy', label: 'Фэнтези' },
  { value: 'scifi', label: 'Sci-Fi' },
];

function setup(props: Record<string, unknown>, onUpdate?: (v: string) => void) {
  const el = document.createElement('div');
  document.body.appendChild(el);
  const fullProps = (
    onUpdate ? { ...props, 'onUpdate:modelValue': onUpdate } : { ...props }
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
  ) as any;
  const app = createApp({
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    render: () => h(UiSelect as any, fullProps),
  });
  app.mount(el);
  return { el, app };
}

describe('UiSelect', () => {
  it('показывает выбранный label', async () => {
    const { el, app } = setup({ modelValue: 'fantasy', options });
    await nextTick();
    expect(el.textContent).toContain('Фэнтези');
    app.unmount();
    el.remove();
  });

  it('выбирает кликом и эмитит значение', async () => {
    let emitted = '';
    const { el, app } = setup({ modelValue: 'fantasy', options }, (v) => (emitted = v));
    await nextTick();
    (el.querySelector('button') as HTMLButtonElement).click();
    await nextTick();
    const opts = el.querySelectorAll('[role="option"]');
    expect(opts.length).toBe(2);
    (opts[1] as HTMLButtonElement).click();
    await nextTick();
    expect(emitted).toBe('scifi');
    app.unmount();
    el.remove();
  });

  it('disabled не открывает список', async () => {
    const { el, app } = setup({ modelValue: '', options, disabled: true });
    await nextTick();
    (el.querySelector('button') as HTMLButtonElement).click();
    await nextTick();
    expect(el.querySelector('[role="listbox"]')).toBeNull();
    app.unmount();
    el.remove();
  });
});
