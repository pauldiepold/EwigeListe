<script setup lang="ts">
import { computed, ref } from 'vue';
import { distributionBins, doublingBins } from '@/Components/Players/distributionBins';
import { formatNumber, formatPercent, formatSigned } from '@/Components/Players/statisticsFormat';
import type { ListComparison, ListDistribution } from '@/types/players-show';

type DistributionKey = keyof ListComparison['distributions'];

const props = defineProps<{
  comparison: ListComparison;
  firstName: string;
}>();

const VIEWS: Array<{
  key: DistributionKey;
  label: string;
  format: (value: number) => string;
  summary: (own: number) => string;
}> = [
  {
    key: 'winrate',
    label: 'Gewinnrate',
    format: (value) => formatPercent(value),
    summary: (own) => `mit ${formatPercent(own)} gewonnenen Spielen`,
  },
  {
    key: 'pointsPerGame',
    label: 'Punkte pro Spiel',
    format: (value) => formatSigned(value, 2),
    summary: (own) => `mit ${formatSigned(own, 2)} Punkten pro Spiel`,
  },
  {
    key: 'gamesPerSolo',
    label: 'Spiele bis Solo',
    format: (value) => formatNumber(value),
    summary: (own) => `mit einem Solo alle ${formatNumber(own)} Spiele`,
  },
  {
    key: 'games',
    label: 'Spiele',
    format: (value) => formatNumber(value),
    summary: (own) => `mit ${formatNumber(own)} Spielen`,
  },
];

const views = computed(() =>
  VIEWS.flatMap((view) => {
    const distribution: ListDistribution | null = props.comparison.distributions[view.key];
    return distribution === null ? [] : [{ ...view, distribution }];
  }),
);

const selectedKey = ref<DistributionKey>('winrate');
const selected = computed(
  () => views.value.find((view) => view.key === selectedKey.value) ?? views.value[0],
);

const bins = computed(() => {
  const { values = [], own = 0 } = selected.value?.distribution ?? {};
  return selected.value?.key === 'games'
    ? doublingBins(values, own, props.comparison.aboveGames)
    : distributionBins(values, own);
});
const highestCount = computed(() => Math.max(...bins.value.map((bin) => bin.count)));
</script>

<template>
  <div v-if="selected" class="space-y-4 text-sm">
    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Statistik wählen">
      <UButton
        v-for="view in views"
        :key="view.key"
        color="neutral"
        :variant="view.key === selected.key ? 'solid' : 'soft'"
        :aria-pressed="view.key === selected.key"
        @click="selectedKey = view.key"
      >
        {{ view.label }}
      </UButton>
    </div>

    <div aria-hidden="true">
      <div class="flex h-36 items-end gap-1">
        <div
          v-for="bin in bins"
          :key="bin.from"
          class="flex h-full min-w-0 flex-1 flex-col items-center justify-end"
        >
          <span
            v-if="bin.isOwn"
            class="pb-1 text-xs font-semibold whitespace-nowrap text-highlighted"
            >{{ firstName }}</span
          >
          <span
            class="w-full rounded-t-sm"
            :class="bin.isOwn ? 'bg-primary' : 'bg-(--ui-text-dimmed)'"
            :style="{ height: `${(bin.count / highestCount) * 80}%` }"
          />
        </div>
      </div>
      <div
        class="flex justify-between border-t border-accented pt-1.5 text-xs text-muted tabular-nums"
      >
        <span>{{ selected.format(bins[0].from) }}</span>
        <span>{{ selected.format(bins[bins.length - 1].to) }}</span>
      </div>
    </div>

    <p>
      <strong class="text-highlighted"
        >Platz {{ selected.distribution.rank }} von
        {{ selected.distribution.values.length }}</strong
      >
      {{ selected.summary(selected.distribution.own) }}.
    </p>
    <p class="text-xs text-muted">
      Je höher der Balken, desto mehr Personen.
      <template v-if="selected.key === 'games'"
        >Jeder Balken umfasst eine doppelt so große Spanne wie der davor.</template
      >
      Verglichen werden alle mit mehr als
      {{ comparison.aboveGames }} Spielen<template v-if="selected.key === 'gamesPerSolo'">
        und mehr als {{ comparison.aboveSoli }} eigenen Soli</template
      >.
    </p>
  </div>
</template>
