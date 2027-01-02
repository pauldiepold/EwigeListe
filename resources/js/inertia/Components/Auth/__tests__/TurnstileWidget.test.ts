import { screen, waitFor } from '@testing-library/vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { Component } from 'vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { TurnstileOptions, TurnstileRender } from '@/types/auth';

const loadErrorText = /Die Sicherheitsprüfung konnte nicht geladen werden/;

const turnstile = {
  render: vi.fn<TurnstileRender>(() => 'widget-1'),
  reset: vi.fn(),
  remove: vi.fn(),
};

let TurnstileWidget: Component;
let scripts: HTMLScriptElement[];

/** Die Optionen, mit denen das Widget gerendert wurde; darüber löst der Test die Callbacks aus. */
function widgetOptions(): TurnstileOptions {
  return turnstile.render.mock.calls[0][1];
}

async function finishLoading(): Promise<void> {
  window.turnstile = turnstile;
  window.onTurnstileLoad?.();
  await waitFor(() => expect(turnstile.render).toHaveBeenCalled());
}

function failLoading(): void {
  scripts.at(-1)?.onerror?.(new Event('error'));
}

beforeEach(async () => {
  // Das Script lädt einmal pro App; jeder Test braucht dafür ein frisches Modul.
  vi.resetModules();
  TurnstileWidget = (await import('@/Components/Auth/TurnstileWidget.vue')).default;

  // happy-dom soll das Script nicht wirklich laden.
  scripts = [];
  const appendChild = document.head.appendChild.bind(document.head);
  vi.spyOn(document.head, 'appendChild').mockImplementation((node) => {
    if (node instanceof HTMLScriptElement) {
      scripts.push(node);
      return node;
    }
    return appendChild(node);
  });
});

afterEach(() => {
  vi.restoreAllMocks();
  turnstile.render.mockClear();
  turnstile.remove.mockClear();
  delete window.turnstile;
});

describe('Turnstile-Widget', () => {
  it('reicht das Token weiter und leert es, sobald es abläuft', async () => {
    const onUpdate = vi.fn();
    renderWithUi(TurnstileWidget, { siteKey: 'key', 'onUpdate:token': onUpdate });
    await finishLoading();

    widgetOptions().callback('abc');
    expect(onUpdate).toHaveBeenLastCalledWith('abc');

    widgetOptions()['expired-callback']();
    expect(onUpdate).toHaveBeenLastCalledWith('');
  });

  it('lädt das Script nur einmal und entfernt das Widget beim Verlassen', async () => {
    const { unmount } = renderWithUi(TurnstileWidget, { siteKey: 'key' });
    await finishLoading();
    unmount();
    expect(turnstile.remove).toHaveBeenCalledWith('widget-1');

    renderWithUi(TurnstileWidget, { siteKey: 'key' });
    await waitFor(() => expect(turnstile.render).toHaveBeenCalledTimes(2));
    expect(scripts).toHaveLength(1);
  });

  it('zeigt einen Hinweis, wenn das Script nicht lädt, und versucht es beim nächsten Besuch neu', async () => {
    const { unmount } = renderWithUi(TurnstileWidget, { siteKey: 'key' });
    expect(screen.queryByText(loadErrorText)).toBeNull();

    failLoading();
    await screen.findByText(loadErrorText);
    unmount();

    renderWithUi(TurnstileWidget, { siteKey: 'key' });
    expect(scripts).toHaveLength(2);
    await finishLoading();
    expect(screen.queryByText(loadErrorText)).toBeNull();
  });

  it('zeigt den Hinweis bei einem Fehler von Turnstile, bis ein neuer Versuch gelingt', async () => {
    renderWithUi(TurnstileWidget, { siteKey: 'key' });
    await finishLoading();

    widgetOptions()['error-callback']();
    await screen.findByText(loadErrorText);

    widgetOptions().callback('abc');
    await waitFor(() => expect(screen.queryByText(loadErrorText)).toBeNull());
  });
});
