import type { RecordKey } from '@/types/groups-show';

/** Rekorde, bei denen höchster und niedrigster Wert nebeneinander stehen. */
export const RECORD_PAIRS: Array<{ label: string; highest: RecordKey; lowest: RecordKey }> = [
  { label: 'Punktzahl', highest: 'highestPoints', lowest: 'lowestPoints' },
  { label: 'Gewinnrate', highest: 'highestWinrate', lowest: 'lowestWinrate' },
  { label: 'Solo-Gewinnrate', highest: 'highestSoloWinrate', lowest: 'lowestSoloWinrate' },
  { label: 'Spiele bis Solo', highest: 'mostGamesPerSolo', lowest: 'fewestGamesPerSolo' },
];
export const PAIRED_KEYS = RECORD_PAIRS.flatMap((pair) => [pair.highest, pair.lowest]);
