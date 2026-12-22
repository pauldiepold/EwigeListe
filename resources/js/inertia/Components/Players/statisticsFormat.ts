/** Zahlen der Profil-Statistiken in deutscher Schreibweise; `–` steht für „nicht berechnet“. */
export function formatNumber(value: number | null, decimals = 0): string {
  if (value === null) {
    return '–';
  }
  return value
    .toLocaleString('de-DE', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
    .replace('-', '−');
}

/** Mit Vorzeichen auch bei positiven Werten, für Punkte und Punkteschnitte. */
export function formatSigned(value: number | null, decimals = 0): string {
  return value !== null && value > 0
    ? `+${formatNumber(value, decimals)}`
    : formatNumber(value, decimals);
}

export function formatPercent(value: number | null): string {
  return value === null ? '–' : `${formatNumber(value, 1)} %`;
}

export function formatGames(count: number): string {
  return `${formatNumber(count)} ${count === 1 ? 'Spiel' : 'Spiele'}`;
}
