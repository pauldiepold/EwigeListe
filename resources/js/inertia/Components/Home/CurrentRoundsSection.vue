<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import RoundCard from '@/Components/Home/RoundCard.vue';
import type { HomeRound } from '@/types/home';

defineProps<{
  rounds: HomeRound[];
}>();

/** Bis so lange nach dem letzten Spiel gilt eine Runde als „läuft“. */
const RUNNING_THRESHOLD_MINUTES = 30;

const relativeTime = new Intl.RelativeTimeFormat('de', { numeric: 'auto', style: 'short' });

// Tickt jede halbe Minute, damit „vor 5 Min.“ und „läuft“ ohne Neuladen aktuell bleiben.
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => {
  timer = setInterval(() => (now.value = Date.now()), 30_000);
});
onUnmounted(() => clearInterval(timer));

function minutesSince(isoDate: string): number {
  return Math.max(0, Math.floor((now.value - Date.parse(isoDate)) / 60_000));
}

function isRunning(round: HomeRound): boolean {
  return round.lastGameAt !== null && minutesSince(round.lastGameAt) < RUNNING_THRESHOLD_MINUTES;
}

function lastGameLabel(isoDate: string): string {
  const minutes = minutesSince(isoDate);
  if (minutes < 1) {
    return 'gerade eben';
  }
  if (minutes < 60) {
    return relativeTime.format(-minutes, 'minute');
  }
  return relativeTime.format(-Math.floor(minutes / 60), 'hour');
}
</script>

<template>
  <section>
    <h2 class="mb-4 text-xl font-semibold text-highlighted">Aktuelle Runden</h2>

    <div class="grid gap-3 sm:grid-cols-2">
      <RoundCard v-for="round in rounds" :key="round.id" :round="round">
        <template v-if="isRunning(round)">
          <span class="relative flex size-2" aria-hidden="true">
            <span
              class="absolute inline-flex size-full animate-ping rounded-full bg-success opacity-75 motion-reduce:animate-none"
            />
            <span class="relative inline-flex size-2 rounded-full bg-success" />
          </span>
          <span class="font-medium text-success">läuft</span>
          <span aria-hidden="true">·</span>
        </template>
        <time v-if="round.lastGameAt" :datetime="round.lastGameAt">
          {{ lastGameLabel(round.lastGameAt) }}
        </time>
      </RoundCard>
    </div>
  </section>
</template>
