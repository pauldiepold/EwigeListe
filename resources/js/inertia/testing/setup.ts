import { cleanup } from '@testing-library/vue';
import { afterEach, vi } from 'vitest';

// Ohne `globals: true` räumt Testing Library nicht selbst auf; Modals und Toasts teleportieren
// in `document.body` und blieben sonst für den nächsten Test stehen.
afterEach(() => {
  cleanup();
});

// Festes `matchMedia` für Layout und Breakpoints: Keine Media Query trifft zu,
// die Tests sehen also die Handy-Ansicht ohne Touch.
window.matchMedia = vi.fn((query: string) => ({
  matches: false,
  media: query,
  onchange: null,
  addEventListener: vi.fn(),
  removeEventListener: vi.fn(),
  addListener: vi.fn(),
  removeListener: vi.fn(),
  dispatchEvent: vi.fn(() => false),
}));

// Nuxt UI lädt Icons zur Laufzeit von der Iconify-API nach. Tests bleiben ohne Netz: Diese Anfragen
// hängen still, sonst bräche happy-dom sie beim Abbau mit einem `AbortError` in der Ausgabe ab.
const originalFetch = globalThis.fetch;
globalThis.fetch = (input, init) => {
  const url = input instanceof Request ? input.url : String(input);

  return /^https:\/\/api2?\.(iconify\.design|simplesvg\.com|unisvg\.com)\//.test(url)
    ? new Promise<Response>(() => undefined)
    : originalFetch(input, init);
};
