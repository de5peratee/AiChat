import { onBeforeUnmount, ref } from 'vue';

interface SpeechRecognitionLike {
  lang: string;
  interimResults: boolean;
  continuous: boolean;
  start: () => void;
  stop: () => void;
  onresult: ((event: SpeechRecognitionEventLike) => void) | null;
  onerror: ((event: { error?: string }) => void) | null;
  onend: (() => void) | null;
}

interface SpeechRecognitionEventLike {
  resultIndex: number;
  results: ArrayLike<{ isFinal: boolean; 0: { transcript: string } }>;
}

type SpeechRecognitionCtor = new () => SpeechRecognitionLike;

function recognitionCtor(): SpeechRecognitionCtor | null {
  if (typeof window === 'undefined') return null;
  const candidate = (window as unknown as {
    SpeechRecognition?: SpeechRecognitionCtor;
    webkitSpeechRecognition?: SpeechRecognitionCtor;
  });

  return candidate.SpeechRecognition ?? candidate.webkitSpeechRecognition ?? null;
}

const ERROR_MESSAGES: Record<string, string> = {
  'not-allowed': 'Доступ к микрофону запрещён — разрешите его в настройках браузера.',
  'service-not-allowed': 'Распознавание речи недоступно в этом браузере.',
  'no-speech': 'Речь не распознана — попробуйте ещё раз.',
  'audio-capture': 'Микрофон не найден.',
  network: 'Нет связи с сервисом распознавания.',
};

/**
 * Голосовой ввод (TICKET-036): Web Speech API, ru-RU, interim-текст.
 * Не поддерживается (Firefox/Safari без флага) — supported=false, кнопка не активна.
 */
export function useVoiceInput(onText: (transcript: string, final: boolean) => void) {
  const supported = ref(recognitionCtor() !== null);
  const listening = ref(false);
  const error = ref<string | null>(null);
  let recognition: SpeechRecognitionLike | null = null;

  function start(): void {
    const Ctor = recognitionCtor();
    if (Ctor === null) {
      supported.value = false;
      return;
    }

    error.value = null;
    recognition = new Ctor();
    recognition.lang = 'ru-RU';
    recognition.interimResults = true;
    recognition.continuous = true;

    recognition.onresult = (event): void => {
      let transcript = '';
      let final = false;
      for (let i = event.resultIndex; i < event.results.length; i++) {
        const result = event.results[i];
        transcript += result[0].transcript;
        final = final || result.isFinal;
      }
      if (transcript !== '') onText(transcript, final);
    };

    recognition.onerror = (event): void => {
      error.value = ERROR_MESSAGES[event.error ?? ''] ?? 'Ошибка распознавания речи.';
      listening.value = false;
    };

    recognition.onend = (): void => {
      listening.value = false;
    };

    listening.value = true;
    recognition.start();
  }

  function stop(): void {
    listening.value = false;
    recognition?.stop();
    recognition = null;
  }

  function toggle(): void {
    if (listening.value) {
      stop();
    } else {
      start();
    }
  }

  onBeforeUnmount(stop);

  return { supported, listening, error, start, stop, toggle };
}
