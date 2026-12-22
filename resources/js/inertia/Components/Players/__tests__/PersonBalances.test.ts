import { screen } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';
import PersonBalances from '@/Components/Players/PersonBalances.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { PersonBalance } from '@/types/players-show';

function people(count: number): PersonBalance[] {
  return Array.from({ length: count }, (_, index) => ({
    id: index + 1,
    name: `Person ${index + 1}`,
    path: `/profil/${index + 1}/1`,
    games: 40,
    plus: 100 - index,
    minus: 50,
  }));
}

function names(): string[] {
  return screen
    .getAllByRole('listitem')
    .map((item) => item.textContent?.match(/Person \d+|Alle übrigen/)?.[0] ?? '');
}

describe('PersonBalances', () => {
  it('klappt die mittleren Personen ein und zeigt sie auf Wunsch', async () => {
    renderWithUi(PersonBalances, {
      balances: people(14),
      others: { plus: 3, minus: 1 },
      plusLabel: 'bekommen',
      minusLabel: 'abgegeben',
    });

    expect(names()).toEqual([
      ...[1, 2, 3, 4, 5, 10, 11, 12, 13, 14].map((number) => `Person ${number}`),
      'Alle übrigen',
    ]);

    expect(screen.getByRole('link', { name: 'Person 2' }).getAttribute('href')).toBe(
      '/profil/2/1#am-tisch',
    );

    await userEvent.setup().click(screen.getByRole('button', { name: '4 weitere anzeigen' }));

    expect(names()).toHaveLength(15);
    expect(screen.queryByRole('button')).toBeNull();
  });

  it('zeigt halbe Punkte nur, wo es sie gibt', () => {
    renderWithUi(PersonBalances, {
      balances: [
        { id: 1, name: 'Bea', path: '/profil/1/1', games: 40, plus: 24.5, minus: 5 },
        { id: 2, name: 'Cem', path: '/profil/2/1', games: 40, plus: 5, minus: 8 },
      ],
      plusLabel: 'bekommen',
      minusLabel: 'abgegeben',
    });

    const [bea, cem] = screen.getAllByRole('listitem').map((item) => item.textContent);
    expect(bea).toContain('Saldo: +19,5');
    expect(cem).toMatch(/Saldo: −3\s*$/);
  });
});
