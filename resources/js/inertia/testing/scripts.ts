import { vi } from 'vitest';

/**
 * Hält Scripts zurück, die eine Komponente in den `<head>` hängt, statt sie zu laden. Der Test
 * bekommt sie als Liste und löst `onerror` selbst aus. Andere Elemente (Styles) bleiben echt.
 * Zurückgesetzt wird per `vi.restoreAllMocks()`.
 */
export function holdScripts(): HTMLScriptElement[] {
  const scripts: HTMLScriptElement[] = [];
  const appendChild = document.head.appendChild.bind(document.head);

  vi.spyOn(document.head, 'appendChild').mockImplementation((node) => {
    if (node instanceof HTMLScriptElement) {
      scripts.push(node);
      return node;
    }
    return appendChild(node);
  });

  return scripts;
}
