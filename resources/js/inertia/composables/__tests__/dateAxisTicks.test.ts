import { describe, expect, it } from 'vitest';
import { dateAxisTicks } from '@/composables/dateAxisTicks';

describe('dateAxisTicks', () => {
  it('nennt ab drei Kalenderjahren nur die Jahre', () => {
    expect(dateAxisTicks(['1. Mär 2024', '1. Sep 2024', '1. Jan 2025', '1. Feb 2026'])).toEqual([
      { index: 0, label: '2024' },
      { index: 2, label: '2025' },
      { index: 3, label: '2026' },
    ]);
  });

  it('nennt bei kurzen Zeiträumen Monat und Jahr ohne den Tag', () => {
    expect(dateAxisTicks(['30. Dez 2025', '31. Dez 2025', '1. Jan 2026', '2. Jan 2026'])).toEqual([
      { index: 0, label: 'Dez 2025' },
      { index: 2, label: 'Jan 2026' },
    ]);
  });

  it('lässt eine erste Beschriftung weg, die an die nächste stieße', () => {
    const january = Array.from({ length: 31 }, (_, day) => `${day + 1}. Jan 2026`);

    expect(dateAxisTicks(['31. Dez 2025', ...january])).toEqual([{ index: 1, label: 'Jan 2026' }]);
  });

  it('lässt andere Beschriftungen unangetastet', () => {
    expect(dateAxisTicks(['1', '2'])).toBeNull();
    expect(dateAxisTicks([])).toBeNull();
  });
});
