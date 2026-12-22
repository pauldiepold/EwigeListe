<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import type { ArchiveSortColumn, RoundArchiveRow } from '@/types/rounds-index';

const props = defineProps<{
  rows: RoundArchiveRow[];
  highlightPlayerId: number | null;
  sortColumn: ArchiveSortColumn;
  sortDirection: 'asc' | 'desc';
}>();

const emit = defineEmits<{
  'update:sort': [column: ArchiveSortColumn, direction: 'asc' | 'desc'];
}>();

const SORT_OPTIONS: Array<{ column: ArchiveSortColumn; label: string }> = [
  { column: 'date', label: 'Datum' },
  { column: 'games', label: 'Spiele' },
  { column: 'online', label: 'Online' },
];

// Der Server liefert reine Kalendertage: In UTC gelesen und ausgegeben verrutscht keiner.
const monthFormat = new Intl.DateTimeFormat('de-DE', {
  month: 'long',
  year: 'numeric',
  timeZone: 'UTC',
});
const weekdayFormat = new Intl.DateTimeFormat('de-DE', { weekday: 'short', timeZone: 'UTC' });
const dateFormat = new Intl.DateTimeFormat('de-DE', {
  day: '2-digit',
  month: '2-digit',
  year: '2-digit',
  timeZone: 'UTC',
});

type MonthSection = { month: string | null; rounds: RoundArchiveRow[] };

/** Monate ergeben nur nach Datum sortiert Sinn, sonst ist es eine einzige Liste ohne Überschrift. */
const sections = computed<MonthSection[]>(() => {
  if (props.sortColumn !== 'date') {
    return [{ month: null, rounds: props.rows }];
  }

  const result: MonthSection[] = [];
  for (const round of props.rows) {
    const month = monthFormat.format(new Date(round.date));
    if (result.at(-1)?.month !== month) {
      result.push({ month, rounds: [] });
    }
    result.at(-1)?.rounds.push(round);
  }
  return result;
});

function dateLabel(round: RoundArchiveRow): string {
  const date = new Date(round.date);
  return props.sortColumn === 'date'
    ? `${weekdayFormat.format(date)}, ${date.getUTCDate()}.`
    : dateFormat.format(date);
}

function separator(index: number, count: number): string {
  if (index === count - 1) {
    return '';
  }
  return index === count - 2 ? ' und ' : ', ';
}

function sortBy(column: ArchiveSortColumn): void {
  const reversed = props.sortDirection === 'asc' ? 'desc' : 'asc';
  emit('update:sort', column, props.sortColumn === column ? reversed : 'desc');
}

function sortIcon(column: ArchiveSortColumn): string | undefined {
  if (props.sortColumn !== column) {
    return undefined;
  }
  return props.sortDirection === 'asc' ? 'i-lucide-arrow-up' : 'i-lucide-arrow-down';
}
</script>

<template>
  <div>
    <div class="flex items-center gap-1 text-sm" role="group" aria-label="Sortieren">
      <span class="mr-1 text-muted" aria-hidden="true">Sortieren</span>
      <UButton
        v-for="option in SORT_OPTIONS"
        :key="option.column"
        color="neutral"
        :variant="sortColumn === option.column ? 'soft' : 'ghost'"
        size="sm"
        :label="option.label"
        :icon="sortIcon(option.column)"
        :class="{ 'text-muted': sortColumn !== option.column }"
        :ui="{ leadingIcon: 'text-primary' }"
        :aria-pressed="sortColumn === option.column"
        @click="sortBy(option.column)"
      />
    </div>

    <section v-for="section in sections" :key="section.month ?? 'alle'" class="mt-4">
      <h2 v-if="section.month" class="mb-1 font-bold text-highlighted">{{ section.month }}</h2>
      <!-- Am Handy bis an den Rand wie die Spieltabelle: hebt das Seiten-Padding auf. -->
      <ul class="-mx-4 sm:mx-0">
        <li v-for="round in section.rounds" :key="round.id" class="border-b border-default">
          <Link
            :href="round.path"
            class="grid grid-cols-[4.25rem_1fr_auto] items-baseline gap-x-2 px-4 py-2.5 hover:bg-elevated/60 sm:px-2"
          >
            <time :datetime="round.date" class="text-sm text-muted tabular-nums">
              {{ dateLabel(round) }}
            </time>
            <span class="text-highlighted">
              <template v-for="(player, index) in round.players" :key="player.id"
                ><strong
                  v-if="player.id === highlightPlayerId"
                  class="font-semibold text-primary-600 dark:text-primary-400"
                  >{{ player.firstName }}</strong
                ><template v-else>{{ player.firstName }}</template
                >{{ separator(index, round.players.length) }}</template
              >
            </span>
            <span class="flex items-center gap-1.5 text-sm text-muted tabular-nums">
              <UIcon
                v-if="round.isLive"
                name="i-lucide-wifi"
                class="size-4 shrink-0"
                aria-label="Online"
              />
              <span>
                {{ round.gamesCount }}
                <span class="sm:hidden" aria-hidden="true">Sp.</span>
                <span class="max-sm:sr-only">{{
                  round.gamesCount === 1 ? 'Spiel' : 'Spiele'
                }}</span>
              </span>
            </span>
          </Link>
        </li>
      </ul>
    </section>
  </div>
</template>
