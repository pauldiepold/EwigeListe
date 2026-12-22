import type { GamesChartPayload, GroupMonth, GroupStatistics } from '@/types/groups-show';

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

export type HomeProps = {
  group: GroupStatistics;
  currentRounds: HomeRound[];
  /** Die letzten Runden, nur solange keine aktuell ist. */
  lastRounds: HomeRound[];
  /** `null` für Gäste und solange es keine Spiele gibt. */
  month: GroupMonth | null;
  homeGamesChart?: GamesChartPayload;
};
