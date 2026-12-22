import { describe, expect, it } from 'vitest';
import { distributionBins, doublingBins } from '@/Components/Players/distributionBins';

describe('distributionBins', () => {
  it('zählt jeden Wert genau einmal in Abschnitten mit runden Grenzen', () => {
    const bins = distributionBins([51, 300, 999, 1000, 12305], 1000);

    expect(bins[0]).toEqual({ from: 0, to: 2000, count: 4, isOwn: true });
    expect(bins.at(-1)).toEqual({ from: 12000, to: 14000, count: 1, isOwn: false });
    expect(bins.reduce((sum, bin) => sum + bin.count, 0)).toBe(5);
  });

  it('ordnet Werte auf einer Grenze dem oberen Abschnitt zu, auch unter null', () => {
    const bins = distributionBins([-0.3, 0, 0.3, 0.7], 0.3);

    expect(bins).toHaveLength(11);
    expect(bins.find((bin) => bin.isOwn)?.from).toBeCloseTo(0.3);
    expect(bins.filter((bin) => bin.count > 0).map((bin) => bin.from.toFixed(1))).toEqual([
      '-0.3',
      '0.0',
      '0.3',
      '0.7',
    ]);
  });

  it('kommt mit lauter gleichen Werten zurecht', () => {
    expect(distributionBins([50, 50, 50], 50)).toEqual([
      { from: 50, to: 51, count: 3, isOwn: true },
    ]);
  });
});

describe('doublingBins', () => {
  it('verdoppelt die Abschnitte bis zum höchsten Wert', () => {
    expect(doublingBins([51, 99, 100, 400], 100, 50)).toEqual([
      { from: 50, to: 100, count: 2, isOwn: false },
      { from: 100, to: 200, count: 1, isOwn: true },
      { from: 200, to: 400, count: 0, isOwn: false },
      { from: 400, to: 800, count: 1, isOwn: false },
    ]);
  });
});
