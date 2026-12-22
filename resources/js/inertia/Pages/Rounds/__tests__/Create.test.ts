import { screen, within } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Create from '@/Pages/Rounds/Create.vue';
import { fakeVisits } from '@/testing/fakeVisits';
import { renderWithUi } from '@/testing/renderWithUi';
import type { CreateRoundPlayer } from '@/types/round-create';

const page = vi.hoisted(() => ({
  url: '/runde/erstellen',
  props: {
    auth: { user: { id: 1 }, player: { id: 1, fullName: 'Jonas Berger' } },
    navigation: { currentRoundId: null },
  },
  flash: {},
}));

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
  usePage: () => page,
  Head: { render: () => null },
}));

const ewigeListe = { id: 1, name: 'Ewige Liste', closed: false };
const mittwoch = { id: 2, name: 'Mittwochsrunde', closed: false };
const urlaub = { id: 3, name: 'Hüttenurlaub', closed: false };

function player(id: number, fullName: string): CreateRoundPlayer {
  return {
    id,
    firstName: fullName.split(' ')[0],
    fullName,
    avatarPath: null,
    groups: [ewigeListe, mittwoch, urlaub],
    // Hüttenurlaub ist die Standardliste aller, zählte aber zuletzt nicht.
    profiles: [{ groupId: urlaub.id, default: true }],
  };
}

const players = [
  player(1, 'Jonas Berger'),
  player(2, 'Lena Hoffmann'),
  player(3, 'Max Krüger'),
  player(4, 'Tim Seidel'),
  player(5, 'Clara Vogt'),
];

const lastRound = { playerIds: [4, 1, 5, 2], listIds: [1, 2] };

function renderPage(props: Record<string, unknown> = {}) {
  return renderWithUi(Create, { players, lastRound, ...props });
}

afterEach(() => {
  vi.restoreAllMocks();
});

describe('Neue Runde starten', () => {
  it('übernimmt Personen, Sitzreihenfolge und Listen der letzten Runde', async () => {
    const post = fakeVisits('post');
    const user = userEvent.setup();
    renderPage();

    await user.click(screen.getByRole('button', { name: /Gleiche Runde wie zuletzt/ }));

    expect(screen.queryByRole('button', { name: /Gleiche Runde wie zuletzt/ })).toBeNull();

    await user.click(screen.getByRole('button', { name: 'Runde starten' }));

    expect(post).toHaveBeenCalledWith(
      '/rounds',
      { players: [4, 1, 5, 2], groups: [1, 2], liveGame: false },
      expect.anything(),
    );
  });

  it('bietet ohne letzte Runde nichts zum Übernehmen an', () => {
    renderPage({ lastRound: null });

    expect(screen.queryByRole('button', { name: /Gleiche Runde wie zuletzt/ })).toBeNull();
  });

  it('startet mit zu wenigen Personen nicht und meldet, wie viele fehlen', async () => {
    const post = fakeVisits('post');
    const user = userEvent.setup();
    renderPage();

    await user.click(screen.getByRole('button', { name: 'Runde starten' }));

    expect(post).not.toHaveBeenCalled();
    expect(screen.getByRole('alert').textContent).toContain('Noch 3 Personen fehlen');
  });

  it('übernimmt einen nicht gefundenen Namen in die Registrierung', async () => {
    const user = userEvent.setup();
    renderPage();

    await user.type(screen.getByRole('textbox', { name: 'Person suchen' }), 'Paula von Berg');
    await user.click(screen.getByRole('button', { name: '„Paula von Berg“ neu registrieren' }));

    const dialog = within(await screen.findByRole('dialog'));
    expect((dialog.getByLabelText(/Vorname/) as HTMLInputElement).value).toBe('Paula');
    expect((dialog.getByLabelText(/Nachname/) as HTMLInputElement).value).toBe('von Berg');
  });

  it('bietet nicht an, eine Person neu zu registrieren, die schon in der Runde ist', async () => {
    const user = userEvent.setup();
    renderPage();

    await user.type(screen.getByRole('textbox', { name: 'Person suchen' }), 'Jonas');

    expect(screen.getByText('Ist schon in der Runde.')).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Neue Person registrieren' })).toBeTruthy();
  });

  it('klappt die Regeln über die Rückfrage vor dem Start auf', async () => {
    const user = userEvent.setup();
    renderPage();
    await user.click(screen.getByRole('button', { name: /Gleiche Runde wie zuletzt/ }));
    await user.click(screen.getByRole('tab', { name: /Online/ }));

    expect(screen.getByText('Übliche Regeln')).toBeTruthy();
    expect(screen.queryByRole('switch', { name: 'Königssolo' })).toBeNull();

    await user.click(screen.getByRole('button', { name: 'Runde starten' }));
    await user.click(await screen.findByRole('button', { name: 'Regeln ändern' }));
    await user.click(await screen.findByRole('switch', { name: 'Königssolo' }));

    expect(screen.getByText('Eigene Regeln')).toBeTruthy();
  });
});
