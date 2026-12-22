import { screen } from '@testing-library/vue';
import { describe, expect, it } from 'vitest';
import RecordsSection from '@/Components/Groups/RecordsSection.vue';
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

describe('RecordsSection', () => {
  it('stellt höchsten und niedrigsten Wert gegenüber, auch wenn einer fehlt', () => {
    renderWithUi(RecordsSection, { records });

    expect(rowTexts()).toEqual([
      'Höchste Niedrigste',
      expect.stringMatching(/^Punktzahl ?L? ?−563 ?Lena$/),
      expect.stringMatching(/^J? ?63,9 % ?Jonas ?Gewinnrate ?F? ?40,0 % ?Felix$/),
    ]);
  });

  it('nennt bei einem geteilten Rekord alle, die ihn halten', () => {
    renderWithUi(RecordsSection, { records });

    expect(screen.getByText('Lena, Max, Tim')).toBeTruthy();
  });
});
