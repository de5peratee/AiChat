import { onBeforeUnmount, ref } from 'vue';

/** Реактивный CSS media query (для условного рендера desktop/mobile навигации). */
export function useMediaQuery(query: string) {
  const matches = ref(typeof window !== 'undefined' && window.matchMedia(query).matches);

  if (typeof window === 'undefined') return matches;

  const mql = window.matchMedia(query);
  const handler = (event: MediaQueryListEvent): void => {
    matches.value = event.matches;
  };
  mql.addEventListener('change', handler);
  onBeforeUnmount(() => mql.removeEventListener('change', handler));

  return matches;
}
