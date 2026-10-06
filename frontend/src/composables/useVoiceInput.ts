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

/** Пользовательские настройки микрофона (TICKET-104). */
export interface VoiceInputOptions {
  lang: string;
  deviceId: string;
  autoStop: boolean;
}

const DEFAULT_OPTIONS: VoiceInputOptions = { lang: 'ru-RU', deviceId: '', autoStop: false };

/** Пауза тишины, после которой авто-стоп завершает диктовку. */
const AUTO_STOP_SILENCE_MS = 2500;
const SILENCE_THRESHOLD = 0.06;

/**
 * Голосовой ввод: Web Speech API, interim-текст (пишется в поле сразу, пока говоришь).
 * Параллельно снимаем громкость микрофона через Web Audio — для анимации уровня.
 * Не поддерживается (Firefox/Safari без флага) — supported=false, кнопка не активна.
 */
export function useVoiceInput(onText: (transcript: string, final: boolean) => void, getOptions?: () => VoiceInputOptions) {
  const supported = ref(recognitionCtor() !== null);
  const listening = ref(false);
  const error = ref<string | null>(null);
  const level = ref(0);
  let recognition: SpeechRecognitionLike | null = null;

  let meterStream: MediaStream | null = null;
  let audioCtx: AudioContext | null = null;
  let analyser: AnalyserNode | null = null;
  let meterData: Uint8Array | null = null;
  let meterRaf = 0;
  let lastSoundAt = 0;

  function options(): VoiceInputOptions {
    return getOptions?.() ?? DEFAULT_OPTIONS;
  }

  function startMeter(): void {
    void (async () => {
      try {
        const media = navigator.mediaDevices;
        if (!media?.getUserMedia) return;
        const deviceId = options().deviceId;
        meterStream = await media.getUserMedia({
          audio: deviceId !== '' ? { deviceId: { exact: deviceId } } : true,
        });
        const Ctor = window.AudioContext ?? (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext;
        if (!Ctor) {
          stopMeter();
          return;
        }
        audioCtx = new Ctor();
        const source = audioCtx.createMediaStreamSource(meterStream);
        analyser = audioCtx.createAnalyser();
        analyser.fftSize = 512;
        analyser.smoothingTimeConstant = 0.75;
        source.connect(analyser);
        meterData = new Uint8Array(analyser.fftSize);
        lastSoundAt = Date.now();

        const tick = (): void => {
          if (!analyser || !meterData) return;
          analyser.getByteTimeDomainData(meterData);
          let sum = 0;
          for (let i = 0; i < meterData.length; i++) {
            const value = (meterData[i] - 128) / 128;
            sum += value * value;
          }
          const rms = Math.sqrt(sum / meterData.length);
          level.value = Math.min(1, rms * 3.2);

          if (level.value > SILENCE_THRESHOLD) {
            lastSoundAt = Date.now();
          } else if (options().autoStop && Date.now() - lastSoundAt > AUTO_STOP_SILENCE_MS) {
            stop();

            return;
          }

          meterRaf = requestAnimationFrame(tick);
        };
        meterRaf = requestAnimationFrame(tick);
      } catch {
        stopMeter();
      }
    })();
  }

  function stopMeter(): void {
    if (meterRaf) cancelAnimationFrame(meterRaf);
    meterRaf = 0;
    analyser = null;
    meterData = null;
    if (audioCtx) void audioCtx.close().catch(() => undefined);
    audioCtx = null;
    meterStream?.getTracks().forEach((track) => track.stop());
    meterStream = null;
    level.value = 0;
  }

  function start(): void {
    const Ctor = recognitionCtor();
    if (Ctor === null) {
      supported.value = false;
      return;
    }

    error.value = null;
    recognition = new Ctor();
    recognition.lang = options().lang || 'ru-RU';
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
      stopMeter();
    };

    recognition.onend = (): void => {
      listening.value = false;
      stopMeter();
    };

    listening.value = true;
    recognition.start();
    startMeter();
  }

  function stop(): void {
    listening.value = false;
    recognition?.stop();
    recognition = null;
    stopMeter();
  }

  function toggle(): void {
    if (listening.value) {
      stop();
    } else {
      start();
    }
  }

  onBeforeUnmount(stop);

  return { supported, listening, error, level, start, stop, toggle };
}
