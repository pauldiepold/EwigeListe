<script setup lang="ts">
import { computed } from 'vue';
import { formatStatistic } from '@/Components/Groups/recordFormat';
import type { GroupStatRow } from '@/types/groups-show';

/** Der Slot nimmt das Diagramm auf; jede Seite lädt es auf ihre Weise nach. */
const props = defineProps<{
  stats: GroupStatRow[];
}>();

/** Kurz, weil die Überschrift schon „Anzahl der Spiele“ sagt. */
const FIGURES: Array<{ key: GroupStatRow['key']; label: string }> = [
  { key: 'totalGames', label: 'insgesamt' },
  { key: 'gamesPerRound', label: 'pro Runde' },
  { key: 'pointsPerGame', label: 'Punkte pro Spiel' },
];

const figures = computed(() =>
  FIGURES.map(({ key, label }) => ({
    key,
    label,
    value: formatStatistic(props.stats.find((row) => row.key === key)?.value ?? 0),
  })),
);
</script>

<template>
  <section class="flex flex-col">
    <h2 class="mb-3 text-xl font-semibold text-highlighted">Anzahl der Spiele</h2>

    <div class="flex-1 rounded-lg border border-default p-3">
      <dl class="grid grid-cols-3 gap-2">
        <div v-for="figure in figures" :key="figure.key" class="flex flex-col-reverse justify-end">
          <dt class="text-xs text-muted">{{ figure.label }}</dt>
          <dd class="text-xl font-bold text-highlighted tabular-nums">{{ figure.value }}</dd>
        </div>
      </dl>

      <div v-if="$slots.default" class="mt-3">
        <slot />
      </div>
    </div>
  </section>
</template>
