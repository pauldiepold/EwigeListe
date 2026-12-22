<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatGames, formatNumber } from '@/Components/Players/statisticsFormat';
import PlayerAvatar from '@/Components/Rounds/PlayerAvatar.vue';
import { leadingPoints } from '@/Components/Rounds/standings';
import { show as showRound } from '@/routes/rounds';
import type { HomeRound } from '@/types/home';

/** Runde auf der Startseite; der Slot nennt, wann zuletzt gespielt wurde. */
const props = defineProps<{
  round: HomeRound;
}>();

const highestPoints = computed(() =>
  leadingPoints(props.round.players.map((player) => player.points)),
);
</script>

<template>
  <Link
    :href="showRound.url({ round: round.id })"
    class="group block rounded-lg border p-3 shadow-sm transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-primary"
    :class="
      round.isOwn
        ? 'border-primary/40 bg-primary/10 hover:border-primary/70'
        : 'border-default bg-elevated hover:border-accented'
    "
  >
    <div class="flex items-center gap-1.5 text-sm text-muted">
      <slot />
      <span aria-hidden="true">·</span>
      <span>{{ formatGames(round.gamesCount) }}</span>
      <UIcon v-if="round.isLive" name="i-lucide-wifi" class="size-4 shrink-0" aria-label="Online" />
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
</template>
