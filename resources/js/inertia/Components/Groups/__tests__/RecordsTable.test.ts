import { screen } from '@testing-library/vue';
import { describe, expect, it } from 'vitest';
import RecordsTable from '@/Components/Groups/RecordsTable.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { RecordRow } from '@/types/groups-show';

const holder = (firstName: string) => ({ firstName, avatarPath: null, path: null });

const records: RecordRow[] = [
  { key: 'mostGames', label: 'Meiste Spiele', value: 1913, isPercentage: false, holders: [holder('Lena'), holder('Max'), holder('Tim')] }, // prettier-ignore
  { key: 'lowestPoints', label: 'Niedrigste Punktzahl', value: -563, isPercentage: false, holders: [holder('Lena')] }, // prettier-ignore
  { key: 'highestWinrate', label: 'Höchste Gewinnrate', value: 63.9, isPercentage: true, holders: [holder('Jonas')] }, // prettier-ignore
  { key: 'lowestWinrate', label: 'Niedrigste Gewinnrate', value: 40, isPercentage: true, holders: [holder('Felix')] }, // prettier-ignore
];

function rowTexts(): string[] {
  return screen
    .getAllByRole('row')
    .map((row) => (row.textContent ?? '').replace(/\s+/g, ' ').trim());
}

describe('RecordsTable', () => {
  it('stellt höchsten und niedrigsten Wert nebeneinander und listet den Rest einzeln', () => {
    renderWithUi(RecordsTable, { records });

    expect(rowTexts()).toEqual([
      'Höchste Niedrigste',
      'Punktzahl –−563 Lena',
      'Gewinnrate 63,9 % Jonas40,0 % Felix',
      'Meiste Spiele 1.913 Lena, Max und Tim',
    ]);
  });
});
