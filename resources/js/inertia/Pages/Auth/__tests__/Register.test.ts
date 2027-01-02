import { screen, waitFor } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Register from '@/Pages/Auth/Register.vue';
import { fakeVisits } from '@/testing/fakeVisits';
import { renderWithUi } from '@/testing/renderWithUi';
import type { TurnstileRender } from '@/types/auth';

const page = vi.hoisted(() => ({
  url: '/register',
  props: { auth: { user: null, player: null }, navigation: { currentRoundId: null } },
  flash: {},
}));

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
  usePage: () => page,
  Head: { render: () => null },
}));

afterEach(() => {
  vi.restoreAllMocks();
  delete window.turnstile;
});

describe('Registrieren', () => {
  it('schickt das Captcha-Token mit und holt nach einem Fehler ein neues', async () => {
    const appendChild = document.head.appendChild.bind(document.head);
    vi.spyOn(document.head, 'appendChild').mockImplementation((node) =>
      node instanceof HTMLScriptElement ? node : appendChild(node),
    );
    const post = fakeVisits('post', { errors: { email: 'E-Mail ist schon vergeben.' } });
    const render = vi.fn<TurnstileRender>(() => 'widget-1');
    const reset = vi.fn();
    window.turnstile = { render, reset, remove: vi.fn() };

    renderWithUi(Register, { captchaSiteKey: 'site-key' });
    window.onTurnstileLoad?.();
    await waitFor(() => expect(render).toHaveBeenCalled());
    expect(render.mock.calls[0][1].sitekey).toBe('site-key');
    render.mock.calls[0][1].callback('abc');

    const submit = screen.getByRole('button', { name: 'Registrieren' });
    await userEvent.setup().click(submit);

    expect(post).toHaveBeenCalledWith(
      '/register',
      expect.objectContaining({ 'cf-turnstile-response': 'abc' }),
      expect.anything(),
    );
    expect(reset).toHaveBeenCalledWith('widget-1');
  });
});
