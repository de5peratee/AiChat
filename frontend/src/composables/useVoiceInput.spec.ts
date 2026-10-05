// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest';
import { createApp, h } from 'vue';
import { useVoiceInput } from '@/composables/useVoiceInput';

class FakeRecognition {
  lang = '';
  interimResults = false;
  continuous = false;
  onresult: ((event: unknown) => void) | null = null;
  onerror: ((event: { error?: string }) => void) | null = null;
  onend: (() => void) | null = null;
  start = vi.fn();
  stop = vi.fn();
  static last: FakeRecognition | null = null;

  constructor() {
    FakeRecognition.last = this;
  }
}

function setup() {
  (window as unknown as { SpeechRecognition?: unknown }).SpeechRecognition = FakeRecognition;
  const received: Array<{ text: string; final: boolean }> = [];

  const app = createApp({
    setup() {
      return { voice: useVoiceInput((text, final) => received.push({ text, final })) };
    },
    render: () => h('div'),
  });

  const el = document.createElement('div');
  const vm = app.mount(el) as unknown as {
    voice: ReturnType<typeof useVoiceInput>;
  };

  return { vm, received, app };
}

describe('useVoiceInput (TICKET-036)', () => {
  it('стартует распознавание и отдаёт interim+final текст', () => {
    const { vm, received, app } = setup();

    vm.voice.start();
    expect(FakeRecognition.last?.lang).toBe('ru-RU');
    expect(vm.voice.listening.value).toBe(true);

    FakeRecognition.last?.onresult?.({
      resultIndex: 0,
      results: [{ isFinal: false, 0: { transcript: 'иду в ' } }],
    });
    expect(received[0]).toEqual({ text: 'иду в ', final: false });

    FakeRecognition.last?.onresult?.({
      resultIndex: 0,
      results: [{ isFinal: true, 0: { transcript: 'иду в лес' } }],
    });
    expect(received[1]).toEqual({ text: 'иду в лес', final: true });

    vm.voice.stop();
    expect(vm.voice.listening.value).toBe(false);
    app.unmount();
  });

  it('ошибка распознавания сохраняется и выключает запись', () => {
    const { vm, app } = setup();

    vm.voice.start();
    FakeRecognition.last?.onerror?.({ error: 'not-allowed' });

    expect(vm.voice.listening.value).toBe(false);
    expect(vm.voice.error.value).toContain('микрофон');
    app.unmount();
  });
});
