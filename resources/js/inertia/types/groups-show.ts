import type { ArchiveSort, PaginatedRoundArchiveRows } from '@/types/rounds-index';

export type RecordHolder = {
  firstName: string;
  /** Für Gäste immer `null`. */
  avatarPath: string | null;
  path: string | null;
};

export type RecordKey =
  | 'mostGames'
  | 'highestPoints'
  | 'lowestPoints'
  | 'highestWinrate'
  | 'lowestWinrate'
  | 'highestSoloWinrate'
  | 'lowestSoloWinrate'
  | 'fewestGamesPerSolo'
  | 'mostGamesPerSolo'
  | 'winStreak'
  | 'loseStreak'
  | 'mostGamesDay'
  | 'mostGamesMonth';

export type RecordRow = {
  key: RecordKey;
  label: string;
  value: number;
  isPercentage: boolean;
  holders: RecordHolder[];
};

export type StatRow = {
  label: string;
  value: string;
};

export type GroupStatRow = {
  key: 'totalGames' | 'pointsPerGame' | 'gamesPerRound';
  label: string;
  value: number;
};

export type GroupStatistics = {
  records: RecordRow[];
  stats: GroupStatRow[];
};

export type GamesChartPayload = {
  gameDates: string[];
  gameCounter: number[];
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

export type GroupMonth = {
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

export type GroupMember = {
  id: number;
  fullName: string;
  firstName: string;
  path: string | null;
  avatarPath: string | null;
  games: number;
  points: number;
  pointsPerGame: number;
  soli: number;
};

export type BadgeType = 'points' | 'games';

export type BadgeWinner = {
  firstName: string;
  value: number;
  path: string | null;
};

/** Ein Monat mit mindestens einem Abzeichen; `month` zählt ab 1. */
export type BadgeMonth = { month: number } & Record<BadgeType, BadgeWinner | null>;

export type BadgeYear = {
  year: number;
  months: BadgeMonth[];
};

export type GroupShowProps = {
  group: {
    id: number;
    name: string;
    closed: boolean;
  };
  members: GroupMember[];
  statistics: GroupStatistics;
  /** `null`, solange es keine Spiele gibt. */
  month: GroupMonth | null;
  badges: BadgeYear[];
  rounds: PaginatedRoundArchiveRows;
  archiveSort: ArchiveSort;
  hasGamesChart: boolean;
  gamesChart?: GamesChartPayload;
  canJoin: boolean;
  canLeave: boolean;
  canClose: boolean;
};
