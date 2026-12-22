import { screen } from '@testing-library/vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import MonthSection from '@/Components/Groups/MonthSection.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { GroupMonth } from '@/types/groups-show';

const month: GroupMonth = {
  year: 2026,
  month: 12,
  gamesCount: 1,
  roundsCount: 1,
  standings: [
    { rank: 1, playerId: 1, firstName: 'Lena', avatarPath: null, path: null, points: 20, isOwn: false }, // prettier-ignore
    { rank: 7, playerId: 2, firstName: 'Jonas', avatarPath: null, path: null, points: -4, isOwn: true }, // prettier-ignore
  ],
  mostGames: { value: 1, holders: [{ firstName: 'Lena', path: null }] },
  previousWinner: null,
};

describe('MonthSection', () => {
  beforeEach(() => vi.useFakeTimers({ toFake: ['Date'] }));
  afterEach(() => vi.useRealTimers());

  it('nennt das Jahr erst, wenn der Monat im Vorjahr liegt', async () => {
    vi.setSystemTime(new Date(2026, 11, 22));
    const { unmount } = renderWithUi(MonthSection, { month });
    expect(screen.getByRole('heading').textContent).toBe('Dezember');
    unmount();

    vi.setSystemTime(new Date(2027, 0, 3));
    renderWithUi(MonthSection, { month });
    expect(screen.getByRole('heading').textContent).toBe('Dezember 2026');
  });

  it('zeigt den eigenen Platz auch hinter den ersten drei', () => {
    vi.setSystemTime(new Date(2026, 11, 22));
    renderWithUi(MonthSection, { month });

    const rows = screen
      .getAllByRole('listitem')
      .map((row) => (row.textContent ?? '').replace(/\s+/g, ' ').trim());
    expect(rows[1]).toMatch(/^7 .*Jonas ?−4$/);
  });
});
