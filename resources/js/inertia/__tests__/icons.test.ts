// @ts-expect-error Virtuelles Modul des Nuxt-UI-Plugins, ohne Typen.
import { init } from 'virtual:nuxt-ui-icons';
import { expect, it } from 'vitest';

const sources = import.meta.glob<string>(['../**/*.{vue,ts}', '!../**/__tests__/**'], {
  query: '?raw',
  import: 'default',
  eager: true,
});

it('liefert alle Icons mit der App aus, statt sie von api.iconify.design zu laden', () => {
  const bundled = new Set<string>();
  init((name: string) => bundled.add(name.replace(':', '-')));

  const used = Object.values(sources).flatMap((source) =>
    [...source.matchAll(/['"`]i-([a-z0-9]+(?:-[a-z0-9]+)+)['"`]/g)].map((match) => match[1]),
  );

  expect(used).toContain('lucide-house');
  expect(used.filter((name) => !bundled.has(name))).toEqual([]);
});
