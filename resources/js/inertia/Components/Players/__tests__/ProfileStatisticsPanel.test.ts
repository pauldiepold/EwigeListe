import { screen } from '@testing-library/vue';
import { describe, expect, it } from 'vitest';
import ProfileStatisticsPanel from '@/Components/Players/ProfileStatisticsPanel.vue';
import { renderWithUi } from '@/testing/renderWithUi';
import type { PlayedGames, ProfileKeyFigures } from '@/types/players-show';

const figures: ProfileKeyFigures = {
  points: { total: 412, thisMonth: -18, perGame: 0.32, perWin: 5.12, perLoss: -4.88 },
  games: { total: 1284, thisMonth: 23, perDay: 0.46, won: 668, lost: 616, winrate: 52 },
  normalGames: { total: 1094, won: 572, lost: 522, winrate: 52.3 },
  againstSolo: { total: 149, won: 69, lost: 80, winrate: 46.3 },
  soli: {
    total: 41,
    won: 27,
    lost: 14,
    winrate: 65.9,
    gamesPerSolo: 31,
    points: 186,
    pointsPerSolo: 4.54,
  },
  records: {
    mostGamesDay: { value: 38, period: 'am 27.12.2022' },
    mostGamesMonth: { value: 214, period: 'im Dezember 2022' },
    highestPoints: { value: 487, period: 'am 12.3.2025' },
    lowestPoints: { value: -58, period: 'am 2.5.2019' },
    winStreak: { value: 11, period: '14.2. – 16.2.2024' },
    loseStreak: { value: 9, period: 'am 8.7.2021' },
  },
  gamesCreated: { total: 388, rate: 34.1 },
};

const playedGames: PlayedGames = {
  pointsFromWins: 3418,
  pointsFromLosses: -3006,
  recentResults: [true, false, true, true],
};

function renderPanel(statistics: ProfileKeyFigures | null): void {
  renderWithUi(ProfileStatisticsPanel, {
    profile: { joinedLabel: 'Registriert seit dem 14.03.2019', statistics, opportunityCosts: null },
    playedGames: statistics ? playedGames : null,
    badges: [],
    badgeCount: 0,
  });
}

function section(name: string): string {
  return screen.getByRole('region', { name }).textContent?.replace(/\s+/g, ' ') ?? '';
}

describe('ProfileStatisticsPanel', () => {
  it('zeigt die Bilanz jeder Spielart in deutscher Schreibweise', () => {
    renderPanel(figures);

    expect(section('Bilanz')).toContain('Alle Spiele 1.284 Spiele');
    expect(section('Bilanz')).toContain('Gewinnrate: 65,9 %');
    expect(section('Punkte')).toContain('−4,88');
    expect(section('Soli')).toContain('Jedes 31. Spiel ist ein eigenes Solo.');
    expect(screen.getByText('−18 in diesem Monat')).toBeTruthy();
  });

  it('zeigt, woraus Spiele und Punktestand bestehen', () => {
    renderPanel(figures);

    expect(section('Bilanz')).toContain('Gegen ein Solo 149 Spiele');
    expect(section('Bilanz')).toContain('Letzte 4 Spiele: 3 gewonnen');
    expect(section('Punkte')).toMatch(/Siege ?\+3\.418/);
    expect(section('Punkte')).toMatch(/Niederlagen ?−3\.006/);
    expect(section('Soli')).toMatch(/gegen ein Solo ?149/);
  });

  it('lässt „Gegen ein Solo“ weg, solange es nicht berechnet ist', () => {
    renderPanel({ ...figures, againstSolo: null });

    expect(section('Bilanz')).not.toContain('Gegen ein Solo');
    expect(section('Soli')).not.toContain('Aufteilung aller Spiele');
  });

  it('lässt ohne Soli alle Solo-Kennzahlen weg', () => {
    renderPanel({
      ...figures,
      soli: {
        total: 0,
        won: 0,
        lost: 0,
        winrate: null,
        gamesPerSolo: null,
        points: 0,
        pointsPerSolo: null,
      },
    });

    expect(section('Soli')).toContain('Noch kein eigenes Solo gespielt.');
    expect(section('Punkte')).not.toContain('pro Solo');
  });

  it('zeigt unter zehn Spielen nur den Hinweis', () => {
    renderPanel(null);

    expect(screen.getByText('Statistiken werden ab dem 10. Spiel angezeigt.')).toBeTruthy();
    expect(screen.queryByRole('region', { name: 'Bilanz' })).toBeNull();
  });
});
