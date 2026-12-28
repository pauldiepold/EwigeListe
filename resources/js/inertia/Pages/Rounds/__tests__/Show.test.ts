import { afterEach, describe, expect, it, vi } from 'vitest';
import Show from '@/Pages/Rounds/Show.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { RoundShow } from '@/types/round-show';

const page = vi.hoisted(() => ({
  url: '/runde/7',
  props: {
    auth: { user: { id: 1 }, player: { id: 5, fullName: 'Paul D.' } },
    navigation: { currentRoundId: 7 },
  },
  flash: {},
}));

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
  usePage: () => page,
  Head: { render: () => null },
}));

const offlineRound: RoundShow = {
  id: 7,
  isLive: false,
  canUpdate: true,
  viewerIsActive: true,
  hasChart: false,
  lastGameId: null,
  lastGame: null,
  players: [],
  activePlayers: [],
  games: [],
  info: {
    gamesCount: 0,
    averageGameMinutes: null,
    startedBy: 'Paul D.',
    startedAt: '28.12.2026',
    lastGameBy: null,
    lastGameAt: null,
    rules: null,
  },
  lists: [],
};

afterEach(() => {
  Reflect.deleteProperty(navigator, 'wakeLock');
});

describe('Rundenübersicht', () => {
  it('hält bei einer Offline-Runde den Bildschirm an, solange sie offen ist', async () => {
    const release = vi.fn(() => Promise.resolve());
    const request = vi.fn(() => Promise.resolve({ released: false, release }));
    Object.defineProperty(navigator, 'wakeLock', { value: { request }, configurable: true });

    const { unmount } = renderWithUi(Show, { round: offlineRound });
    await vi.waitFor(() => expect(request).toHaveBeenCalledWith('screen'));

    unmount();
    await vi.waitFor(() => expect(release).toHaveBeenCalledTimes(1));
  });
});
