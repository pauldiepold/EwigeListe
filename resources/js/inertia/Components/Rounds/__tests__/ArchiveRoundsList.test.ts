import { screen, within } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import ArchiveRoundsList from '@/Components/Rounds/ArchiveRoundsList.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { RoundArchiveRow } from '@/types/rounds-index';

function round(id: number, date: string): RoundArchiveRow {
  return {
    id,
    path: `/runde/${id}`,
    date,
    gamesCount: 12,
    isLive: false,
    players: [
      { id: 1, firstName: 'Anna' },
      { id: 2, firstName: 'Ben' },
      { id: 3, firstName: 'Cem' },
    ],
  };
}

const rows = [round(3, '2026-12-06'), round(2, '2026-12-01'), round(1, '2026-11-29')];

describe('ArchiveRoundsList', () => {
  it('fasst nach Datum sortierte Runden je Monat zusammen', () => {
    renderWithUi(ArchiveRoundsList, {
      rows,
      highlightPlayerId: null,
      sortColumn: 'date',
      sortDirection: 'desc',
    });

    expect(screen.getAllByRole('heading').map((heading) => heading.textContent)).toEqual([
      'Dezember 2026',
      'November 2026',
    ]);
    const [newest] = screen.getAllByRole('link');
    expect(newest.textContent).toContain('So, 6.');
    expect(newest.textContent).toContain('Anna, Ben und Cem');
  });

  it('zeigt anders sortierte Runden ohne Monate mit vollem Datum', () => {
    renderWithUi(ArchiveRoundsList, {
      rows,
      highlightPlayerId: null,
      sortColumn: 'games',
      sortDirection: 'desc',
    });

    expect(screen.queryByRole('heading')).toBeNull();
    expect(screen.getAllByRole('link')[0].textContent).toContain('06.12.26');
  });

  it('dreht die aktive Sortierung um und beginnt eine neue absteigend', async () => {
    const onSort = vi.fn();
    renderWithUi(ArchiveRoundsList, {
      rows,
      highlightPlayerId: null,
      sortColumn: 'date',
      sortDirection: 'desc',
      'onUpdate:sort': onSort,
    });
    const sorting = within(screen.getByRole('group', { name: 'Sortieren' }));

    await userEvent.click(sorting.getByRole('button', { name: 'Datum' }));
    await userEvent.click(sorting.getByRole('button', { name: 'Spiele' }));

    expect(onSort.mock.calls).toEqual([
      ['date', 'asc'],
      ['games', 'desc'],
    ]);
  });
});
