import { formatNumber, formatPercent } from '@/Components/Players/statisticsFormat';
import type { RecordRow } from '@/types/groups-show';

/** Ganze Zahlen ohne, alle anderen mit einer Nachkommastelle. */
export function formatStatistic(value: number): string {
  return formatNumber(value, Number.isInteger(value) ? 0 : 1);
}

export function formatRecord(record: RecordRow): string {
  return record.isPercentage ? formatPercent(record.value) : formatStatistic(record.value);
}
