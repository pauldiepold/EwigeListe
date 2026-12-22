<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { RECORD_PAIRS } from '@/Components/Groups/recordPairs';
import RecordSide from '@/Components/Home/RecordSide.vue';
import RecordTile from '@/Components/Home/RecordTile.vue';
import { ewigeListe } from '@/routes';
import type { RecordKey, RecordRow } from '@/types/groups-show';

const props = defineProps<{
  records: RecordRow[];
}>();

type Tile = { label: string; record: RecordRow };

const page = usePage();
const isAuthenticated = computed(() => page.props.auth.user !== null);

function recordOf(key: RecordKey): RecordRow | null {
  return props.records.find((record) => record.key === key) ?? null;
}

function tilesOf(definitions: Array<{ key: RecordKey; label: string }>): Tile[] {
  return definitions.flatMap(({ key, label }) => {
    const record = recordOf(key);

    return record ? [{ label, record }] : [];
  });
}

const pairs = computed(() =>
  RECORD_PAIRS.map(({ label, highest, lowest }) => ({
    label,
    highest: recordOf(highest),
    lowest: recordOf(lowest),
  })).filter((pair) => pair.highest || pair.lowest),
);

const streaks = computed(() =>
  tilesOf([
    { key: 'winStreak', label: 'Längste Sieges-Strähne' },
    { key: 'loseStreak', label: 'Längste Pech-Strähne' },
  ]),
);

const mostGames = computed(() =>
  tilesOf([
    { key: 'mostGames', label: 'Insgesamt' },
    { key: 'mostGamesMonth', label: 'Im Monat' },
    { key: 'mostGamesDay', label: 'Am Tag' },
  ]),
);
</script>

<template>
  <section>
    <div class="mb-3 flex items-center justify-between gap-3">
      <h2 class="text-xl font-semibold text-highlighted">Rekorde</h2>
      <Link
        v-if="isAuthenticated"
        :href="ewigeListe.url()"
        class="flex items-center gap-0.5 text-sm font-semibold text-toned hover:text-highlighted"
      >
        Ewige Liste
        <UIcon name="i-lucide-chevron-right" class="size-4" aria-hidden="true" />
      </Link>
    </div>

    <div class="grid gap-2 md:grid-cols-2 md:gap-4">
      <div v-if="pairs.length > 0" class="rounded-lg border border-default px-3">
        <table class="w-full table-fixed border-collapse">
          <thead class="text-xs text-muted">
            <tr>
              <th scope="col" class="pt-2.5 text-left font-normal">Höchste</th>
              <td class="w-22 min-[375px]:w-28" />
              <th scope="col" class="pt-2.5 text-right font-normal">Niedrigste</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-default">
            <tr v-for="pair in pairs" :key="pair.label">
              <td class="py-2">
                <RecordSide v-if="pair.highest" :record="pair.highest" />
              </td>
              <th scope="row" class="py-2 text-center text-sm font-normal text-toned">
                {{ pair.label }}
              </th>
              <td class="py-2">
                <RecordSide v-if="pair.lowest" :record="pair.lowest" align-right />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="flex flex-col gap-2">
        <div v-if="streaks.length > 0" class="grid grid-cols-2 gap-2">
          <RecordTile
            v-for="tile in streaks"
            :key="tile.label"
            v-bind="tile"
            class="rounded-lg bg-elevated p-3"
          />
        </div>
        <div
          v-if="mostGames.length > 0"
          class="flex flex-1 flex-col justify-around gap-2 rounded-lg bg-elevated p-3"
        >
          <h3 class="text-sm font-semibold text-highlighted">Meiste Spiele</h3>
          <div class="grid grid-cols-3 gap-3">
            <RecordTile v-for="tile in mostGames" :key="tile.label" v-bind="tile" />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
