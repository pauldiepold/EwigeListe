<script setup lang="ts">
import { computed } from 'vue';
import RecordHolders from '@/Components/Groups/RecordHolders.vue';
import { formatRecord } from '@/Components/Groups/recordFormat';
import type { RecordKey, RecordRow } from '@/types/groups-show';

const props = defineProps<{
  records: RecordRow[];
}>();

/** Gegenstücke stehen nebeneinander, alle übrigen Rekorde darunter in eigenen Zeilen. */
const PAIRS: Array<{ label: string; highest: RecordKey; lowest: RecordKey }> = [
  { label: 'Punktzahl', highest: 'highestPoints', lowest: 'lowestPoints' },
  { label: 'Gewinnrate', highest: 'highestWinrate', lowest: 'lowestWinrate' },
  { label: 'Solo-Gewinnrate', highest: 'highestSoloWinrate', lowest: 'lowestSoloWinrate' },
  { label: 'Spiele bis Solo', highest: 'mostGamesPerSolo', lowest: 'fewestGamesPerSolo' },
];
const PAIRED_KEYS = PAIRS.flatMap((pair) => [pair.highest, pair.lowest]);

function recordOf(key: RecordKey): RecordRow | null {
  return props.records.find((record) => record.key === key) ?? null;
}

const pairs = computed(() =>
  PAIRS.map(({ label, highest, lowest }) => ({
    label,
    cells: [recordOf(highest), recordOf(lowest)],
  })).filter(({ cells }) => cells.some((cell) => cell !== null)),
);

const singles = computed(() => props.records.filter((record) => !PAIRED_KEYS.includes(record.key)));
</script>

<template>
  <div class="max-w-3xl space-y-4 text-sm">
    <table v-if="pairs.length > 0" class="w-full table-fixed border-collapse text-left">
      <thead class="border-b-2 border-accented text-xs text-muted">
        <tr>
          <td class="w-[34%]" />
          <th scope="col" class="pb-1.5 font-semibold">Höchste</th>
          <th scope="col" class="pb-1.5 font-semibold">Niedrigste</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="pair in pairs" :key="pair.label" class="border-b border-default">
          <th scope="row" class="py-2 pr-2 font-normal text-toned">{{ pair.label }}</th>
          <td v-for="(record, index) in pair.cells" :key="index" class="py-2 pr-2">
            <template v-if="record">
              <strong class="mr-1.5 font-semibold text-highlighted tabular-nums">{{
                formatRecord(record)
              }}</strong>
              <RecordHolders :holders="record.holders" />
            </template>
            <span v-else class="text-dimmed">–</span>
          </td>
        </tr>
      </tbody>
    </table>

    <table class="w-full table-fixed border-collapse text-left">
      <tbody>
        <tr
          v-for="record in singles"
          :key="record.key"
          class="border-b border-default last:border-b-0"
        >
          <th scope="row" class="w-[60%] py-2 pr-2 font-normal text-toned sm:w-[67%]">
            {{ record.label }}
          </th>
          <td class="py-2">
            <strong class="mr-1.5 font-semibold text-highlighted tabular-nums">{{
              formatRecord(record)
            }}</strong>
            <RecordHolders :holders="record.holders" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
