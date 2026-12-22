export type DateAxisTick = { index: number; label: string };

const DATE_LABEL = /^\d+\. (.+) (\d{4})$/;

/** Ab so vielen Kalenderjahren stehen an der Achse nur noch Jahre. */
const MIN_YEARS = 3;

/** Ein erster Abschnitt, der kürzer ist als dieser Anteil, bekommt keine Beschriftung: Sie stieße an die nächste. */
const MIN_FIRST_SHARE = 0.08;

/**
 * Achsenbeschriftung für Tageslabels wie „5. Sep 2025“, ohne den Tag: je Jahr eine Marke, bei
 * kurzen Zeiträumen je Monat. `null`, wenn die Labels keine Tage sind.
 */
export function dateAxisTicks(labels: string[]): DateAxisTick[] | null {
  const dates = labels.map((label) => DATE_LABEL.exec(label));
  if (dates.length === 0 || dates.includes(null)) {
    return null;
  }

  const years = dates.map((date) => date![2]);
  const showYears = new Set(years).size >= MIN_YEARS;
  const names = showYears ? years : dates.map((date) => `${date![1]} ${date![2]}`);

  const ticks = names
    .map((label, index) => ({ index, label }))
    .filter(({ index, label }) => label !== names[index - 1]);

  if (ticks.length > 1 && ticks[1].index < labels.length * MIN_FIRST_SHARE) {
    ticks.shift();
  }

  return ticks;
}
