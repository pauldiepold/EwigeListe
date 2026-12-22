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

export type ProfileChartPayload = GamesChartPayload & {
  dates: string[];
  points: number[];
};

export type PlayerShowProps = {
  player: {
    id: number;
    fullName: string;
    avatarPath: string | null;
    avatarFullPath: string | null;
    editableUserId: number | null;
  };
  groupOptions: GroupOption[];
  selectedGroupId: number;
  profile: ProfileStatistics;
  playedGames: PlayedGames | null;
  badges: BadgeYear[];
  badgeCount: number;
  rounds: PaginatedRoundArchiveRows;
  archiveSort: ArchiveSort;
  profileChart?: ProfileChartPayload;
};
