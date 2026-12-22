import type { BadgeYear, GamesChartPayload, StatRow } from '@/types/groups-show';
import type { ArchiveSort, GroupOption, PaginatedRoundArchiveRows } from '@/types/rounds-index';

export type WinLossBalance = {
  total: number;
  won: number;
  lost: number;
  winrate: number | null;
};

/** Ein Rekord mit fertig formuliertem Zeitpunkt, z. B. „am 15.1.2023“. */
export type ProfileRecord = {
  value: number;
  period: string | null;
};

export type ProfileKeyFigures = {
  points: {
    total: number;
    thisMonth: number;
    perGame: number | null;
    perWin: number | null;
    perLoss: number | null;
  };
  games: WinLossBalance & { thisMonth: number; perDay: number | null };
  normalGames: WinLossBalance;
  /** `null`, solange die Normalspiele nicht berechnet sind. */
  againstSolo: WinLossBalance | null;
  soli: WinLossBalance & {
    gamesPerSolo: number | null;
    points: number;
    pointsPerSolo: number | null;
  };
  records: {
    mostGamesDay: ProfileRecord;
    mostGamesMonth: ProfileRecord;
    highestPoints: ProfileRecord;
    lowestPoints: ProfileRecord;
    winStreak: ProfileRecord;
    loseStreak: ProfileRecord;
  };
  gamesCreated: { total: number; rate: number | null };
};

export type ProfileStatistics = {
  joinedLabel: string;
  statistics: ProfileKeyFigures | null;
  opportunityCosts: StatRow[] | null;
};

/** Direkt aus den Spielen berechnet; `recentResults`: gewonnen oder nicht, das neueste am Ende. */
export type PlayedGames = {
  pointsFromWins: number;
  pointsFromLosses: number;
  recentResults: boolean[];
};

/** Werte aller verglichenen Personen, aufsteigend sortiert, samt eigenem Wert und Platz. */
export type ListDistribution = {
  own: number;
  values: number[];
  rank: number;
};

/** Vergleich mit allen Personen der Liste, die mehr als `aboveGames` Spiele haben. */
export type ListComparison = {
  size: number;
  aboveGames: number;
  /** Werte zu Soli vergleichen nur Personen mit mehr als so vielen Soli. */
  aboveSoli: number;
  ranks: { points: number; games: number; winrate: number };
  /** Durchschnittliche Gewinnraten; jede Person zählt gleich viel. */
  averages: {
    games: number | null;
    normalGames: number | null;
    againstSolo: number | null;
    soli: number | null;
  };
  distributions: {
    winrate: ListDistribution | null;
    pointsPerGame: ListDistribution | null;
    gamesPerSolo: ListDistribution | null;
    games: ListDistribution | null;
  };
};

/** Punkte mit oder gegen eine Person; `minus` ist immer positiv. */
export type PersonBalance = {
  id: number;
  name: string;
  /** Profil der Person, möglichst in derselben Liste. */
  path: string;
  games: number;
  plus: number;
  minus: number;
};

export type TableStatistics = {
  /** Erst ab so vielen Spielen erscheint eine Person einzeln. */
  minimumGames: number;
  rounds: { total: number; won: number };
  /** Beide Listen beginnen mit dem höchsten Saldo. */
  duos: PersonBalance[];
  pointFlows: PersonBalance[];
  /** Alle, die in `pointFlows` nicht einzeln stehen. */
  otherPointFlows: { plus: number; minus: number } | null;
};

export type ProfileChartPayload = GamesChartPayload & {
  dates: string[];
  points: number[];
};

export type PlayerShowProps = {
  player: {
    id: number;
    firstName: string;
    fullName: string;
    avatarPath: string | null;
    avatarFullPath: string | null;
    editableUserId: number | null;
  };
  groupOptions: GroupOption[];
  selectedGroupId: number;
  profile: ProfileStatistics;
  playedGames: PlayedGames | null;
  /** `null` bei zu wenigen Spielen oder zu wenigen vergleichbaren Personen. */
  listComparison: ListComparison | null;
  badges: BadgeYear[];
  badgeCount: number;
  rounds: PaginatedRoundArchiveRows;
  archiveSort: ArchiveSort;
  profileChart?: ProfileChartPayload;
  tableStatistics?: TableStatistics;
};
