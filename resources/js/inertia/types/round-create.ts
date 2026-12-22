export type CreateRoundList = {
  id: number;
  name: string;
  closed: boolean;
};

export type CreateRoundProfile = {
  groupId: number;
  default: boolean;
};

export type CreateRoundPlayer = {
  id: number;
  firstName: string;
  fullName: string;
  avatarPath: string | null;
  groups: CreateRoundList[];
  profiles: CreateRoundProfile[];
};

/** Vorlage für „Gleiche Runde wie zuletzt“, die Spieler in Sitzreihenfolge. */
export type LastRound = {
  playerIds: number[];
  listIds: number[];
};
