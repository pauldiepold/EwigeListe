<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatNumber } from '@/Components/Players/statisticsFormat';
import PlayerAvatar from '@/Components/Rounds/PlayerAvatar.vue';
import { leadingPoints } from '@/Components/Rounds/standings';
import { show as showRound } from '@/routes/rounds';
import type { HomeRound } from '@/types/home';

const props = defineProps<{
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

const cards = computed(() =>
  props.rounds.map((round) => ({
    round,
    highestPoints: leadingPoints(round.players.map((player) => player.points)),
  })),
);
</script>

<template>
  <section v-if="rounds.length > 0" class="mb-8">
    <h2 class="mb-4 text-xl font-semibold text-highlighted">Aktuelle Runden</h2>

    <div class="grid gap-3 sm:grid-cols-2">
      <Link
        v-for="{ round, highestPoints } in cards"
        :key="round.id"
        :href="showRound.url({ round: round.id })"
        class="group block rounded-lg border p-3 shadow-sm transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-primary"
        :class="
          round.isOwn
            ? 'border-primary/40 bg-primary/10 hover:border-primary/70'
            : 'border-default bg-elevated hover:border-accented'
        "
      >
        <div class="flex items-center gap-1.5 text-sm text-muted">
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
          <span aria-hidden="true">·</span>
          <span>{{ round.gamesCount }} {{ round.gamesCount === 1 ? 'Spiel' : 'Spiele' }}</span>
          <UIcon
            v-if="round.isLive"
            name="i-lucide-wifi"
            class="size-4 shrink-0"
            aria-label="Online"
          />
          <UIcon
            name="i-lucide-chevron-right"
            class="ms-auto size-5 shrink-0 text-dimmed transition group-hover:translate-x-0.5 group-hover:text-highlighted"
            aria-hidden="true"
          />
        </div>

        <!-- Aufgebaut wie der Kopf der Spieltabelle. -->
        <ul class="mt-4 flex">
          <li
            v-for="player in round.players"
            :key="player.id"
            class="flex min-w-0 flex-1 flex-col items-center"
          >
            <PlayerAvatar
              :avatar-path="player.avatarPath"
              :first-name="player.firstName"
              :is-leading="player.points === highestPoints"
              avatar-class="bg-accented"
            />
            <span
              class="mt-1.5 w-full truncate text-center text-sm leading-4 font-semibold text-highlighted"
            >
              {{ player.firstName }}
            </span>
            <span
              class="mt-1 leading-5 font-bold tabular-nums"
              :class="player.points === highestPoints ? 'text-highlighted' : 'text-muted'"
            >
              {{ formatNumber(player.points) }}
            </span>
          </li>
        </ul>
      </Link>
    </div>
  </section>
</template>
