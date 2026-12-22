<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatGames, formatSigned } from '@/Components/Players/statisticsFormat';
import type { PersonBalance } from '@/types/players-show';

/** So viele Personen stehen oben und unten, bevor die mittleren eingeklappt werden. */
const VISIBLE_PER_END = 5;

type Row = { id: number; name: string; path?: string; games?: number; plus: number; minus: number };

const props = defineProps<{
  balances: PersonBalance[];
  /** Zusammengefasste Punkte aller, die nicht einzeln erscheinen. */
  others?: { plus: number; minus: number } | null;
  plusLabel: string;
  minusLabel: string;
}>();

const isExpanded = ref(false);

const hiddenCount = computed(() => {
  const count = props.balances.length - 2 * VISIBLE_PER_END;
  return isExpanded.value || count <= 1 ? 0 : count;
});

const top = computed<Row[]>(() =>
  hiddenCount.value > 0 ? props.balances.slice(0, VISIBLE_PER_END) : props.balances,
);
const bottom = computed<Row[]>(() => [
  ...(hiddenCount.value > 0 ? props.balances.slice(-VISIBLE_PER_END) : []),
  ...(props.others ? [{ id: 0, name: 'Alle übrigen', ...props.others }] : []),
]);

const longest = computed(() =>
  Math.max(
    1,
    ...[...props.balances, ...(props.others ? [props.others] : [])].flatMap((row) => [
      row.plus,
      row.minus,
    ]),
  ),
);

/** Ein Punkt teilt sich im Normalspiel auf zwei Personen auf, deshalb sind halbe Punkte möglich. */
function formatPoints(points: number): string {
  return formatSigned(points, Number.isInteger(points) ? 0 : 1);
}
</script>

<template>
  <div class="text-sm">
    <div
      class="grid grid-cols-[6rem_1fr_1fr_3.75rem] gap-x-1.5 pb-2 text-xs text-muted"
      aria-hidden="true"
    >
      <span />
      <span class="text-right">{{ minusLabel }}</span>
      <span>{{ plusLabel }}</span>
      <span class="text-right">Saldo</span>
    </div>
    <template v-for="(rows, index) in [top, bottom]" :key="index">
      <ul v-if="rows.length > 0" class="space-y-2.5" :class="{ 'mt-2.5': index === 1 }">
        <li
          v-for="row in rows"
          :key="row.id"
          class="grid grid-cols-[6rem_1fr_1fr_3.75rem] items-center gap-x-1.5"
        >
          <span class="min-w-0 leading-tight">
            <Link
              v-if="row.path"
              :href="`${row.path}#am-tisch`"
              class="block truncate font-semibold text-highlighted hover:underline"
              >{{ row.name }}</Link
            >
            <span v-else class="block truncate font-semibold text-highlighted">{{ row.name }}</span>
            <span v-if="row.games !== undefined" class="text-xs text-muted">{{
              formatGames(row.games)
            }}</span>
          </span>
          <span class="flex justify-end">
            <span
              class="h-4 min-w-0.5 rounded-l-sm bg-lost"
              :style="{ width: `${(row.minus / longest) * 100}%` }"
              aria-hidden="true"
            />
            <span class="sr-only">{{ minusLabel }}: {{ formatPoints(-row.minus) }}</span>
          </span>
          <span>
            <span
              class="block h-4 min-w-0.5 rounded-r-sm bg-won"
              :style="{ width: `${(row.plus / longest) * 100}%` }"
              aria-hidden="true"
            />
            <span class="sr-only">{{ plusLabel }}: {{ formatPoints(row.plus) }}</span>
          </span>
          <strong class="text-right text-highlighted tabular-nums">
            <span class="sr-only">Saldo: </span>{{ formatPoints(row.plus - row.minus) }}
          </strong>
        </li>
      </ul>
      <UButton
        v-if="index === 0 && hiddenCount > 0"
        color="neutral"
        variant="soft"
        icon="i-lucide-chevrons-up-down"
        block
        class="mt-2.5"
        @click="isExpanded = true"
      >
        {{ hiddenCount }} weitere anzeigen
      </UButton>
    </template>
  </div>
</template>
