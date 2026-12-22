import type { GamesChartPayload, GroupStatistics } from '@/types/groups-show';

export type HomeRoundPlayer = {
  id: number;
  firstName: string;
  avatarPath: string | null;
  /** Punktestand in dieser Runde */
  points: number;
};

export type HomeRound = {
  id: number;
  players: HomeRoundPlayer[];
  gamesCount: number;
  /** ISO-8601 */
  lastGameAt: string | null;
  isLive: boolean;
  isOwn: boolean;
};

export type MonthStanding = {
  /** Gleiche Punkte teilen sich den Platz. */
  rank: number;
  playerId: number;
  firstName: string;
  avatarPath: string | null;
  path: string | null;
  points: number;
  isOwn: boolean;
};

export type HomeMonth = {
  year: number;
  /** Zählt ab 1. */
  month: number;
  gamesCount: number;
  roundsCount: number;
  /** Die ersten drei und dahinter, falls schlechter platziert, der Betrachter. */
  standings: MonthStanding[];
  mostGames: { value: number; holders: Array<{ firstName: string; path: string | null }> };
  previousWinner: { month: number; firstName: string; path: string | null; points: number } | null;
};

export type HomeProps = {
  group: GroupStatistics;
  currentRounds: HomeRound[];
  /** Die letzten Runden, nur solange keine aktuell ist. */
  lastRounds: HomeRound[];
  /** `null` für Gäste und solange es keine Spiele gibt. */
  month: HomeMonth | null;
  homeGamesChart?: GamesChartPayload;
};
