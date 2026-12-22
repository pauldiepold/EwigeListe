export type DistributionBin = {
  from: number;
  to: number;
  count: number;
  isOwn: boolean;
};

const MAX_BINS = 12;

/** Kleinste runde Schrittweite (1, 2, 2,5 oder 5 mal Zehnerpotenz), die `atLeast` erreicht. */
function roundStep(atLeast: number): number {
  const power = 10 ** Math.floor(Math.log10(atLeast));
  return ([1, 2, 2.5, 5].find((factor) => factor * power >= atLeast) ?? 10) * power;
}

/** Teilt die Werte in gleich breite Abschnitte mit runden Grenzen; die obere Grenze gehört zum nächsten. */
export function distributionBins(values: number[], own: number): DistributionBin[] {
  const lowest = Math.min(...values);
  const highest = Math.max(...values);
  const step = lowest === highest ? 1 : roundStep((highest - lowest) / (MAX_BINS - 1));
  // Die Toleranz fängt Rundungsfehler ab, etwa 0,3 / 0,1 = 2,9999…
  const indexOf = (value: number): number => Math.floor(value / step + 1e-9);
  const first = indexOf(lowest);

  return Array.from({ length: indexOf(highest) - first + 1 }, (_, offset) => {
    const index = first + offset;
    return {
      from: index * step,
      to: (index + 1) * step,
      count: values.filter((value) => indexOf(value) === index).length,
      isOwn: indexOf(own) === index,
    };
  });
}

/**
 * Jeder Abschnitt ist doppelt so breit wie der davor, für Werte mit wenigen sehr hohen Ausreißern.
 * Alle Werte müssen mindestens `start` sein.
 */
export function doublingBins(values: number[], own: number, start: number): DistributionBin[] {
  const bins: DistributionBin[] = [];
  const highest = Math.max(...values);

  for (let from = start; from <= highest; from *= 2) {
    const contains = (value: number): boolean => value >= from && value < from * 2;
    bins.push({ from, to: from * 2, count: values.filter(contains).length, isOwn: contains(own) });
  }

  return bins;
}
