import { screen, within } from '@testing-library/vue';
import { describe, expect, it } from 'vitest';
import RoundTable from '@/Components/Rounds/RoundTable.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { RoundGame, RoundPlayer } from '@/types/round-show';

const players: RoundPlayer[] = ['Anna', 'Ben', 'Cem', 'Dana', 'Eli'].map((firstName, seat) => ({
  id: seat + 1,
  firstName,
  path: null,
  avatarPath: null,
  isDealer: seat === 1,
  isActive: seat !== 1,
}));

function game(id: number, points: Array<number | null>): RoundGame {
  return {
    id,
    points: 2,
    isSolo: false,
    isMisplay: false,
    endsDealerCycle: false,
    scores: points.map((score) => ({ points: score, won: (score ?? 0) > 0 })),
  };
}

function renderTable(games: RoundGame[]): void {
  renderWithUi(RoundTable, { players, games, onlinePlayerIds: [] });
}

function head(firstName: string): HTMLElement {
  return screen.getByRole('columnheader', { name: new RegExp(firstName) });
}

describe('RoundTable', () => {
  it('zeigt im Kopf den aktuellen Stand, auch wenn jemand zuletzt ausgesetzt hat', () => {
    renderTable([game(1, [null, 2, 2, -2, -2]), game(2, [3, null, 5, -5, -5])]);

    expect(head('Ben').textContent).toContain('Stand: 2');
    expect(head('Dana').textContent).toContain('Stand: −5');
  });

  it('gibt allen mit dem höchsten Stand eine Krone', () => {
    renderTable([game(1, [null, 2, 2, -2, -2])]);

    expect(within(head('Ben')).queryByLabelText('Vorn')).not.toBeNull();
    expect(within(head('Cem')).queryByLabelText('Vorn')).not.toBeNull();
    expect(within(head('Dana')).queryByLabelText('Vorn')).toBeNull();
  });

  it('zeigt ohne Spiele weder Stand noch Krone', () => {
    renderTable([]);

    expect(screen.queryByText(/Stand/)).toBeNull();
    expect(screen.queryByLabelText('Vorn')).toBeNull();
  });
});
