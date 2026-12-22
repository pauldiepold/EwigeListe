/** Der Punktestand, der vorn liegt; ohne Plus-Punkte liegt niemand vorn. */
export function leadingPoints(points: number[]): number | null {
  const highest = Math.max(...points);

  return Number.isFinite(highest) && highest > 0 ? highest : null;
}
