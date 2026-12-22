<script setup lang="ts">
import RoundCard from '@/Components/Home/RoundCard.vue';
import { create as createRound } from '@/routes/rounds';
import type { HomeRound } from '@/types/home';

/** Steht anstelle der aktuellen Runden, solange gerade niemand spielt. */
defineProps<{
  rounds: HomeRound[];
}>();

function dateLabel(isoDate: string): string {
  const date = new Date(isoDate);

  return date.toLocaleDateString('de-DE', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: date.getFullYear() === new Date().getFullYear() ? undefined : 'numeric',
  });
}
</script>

<template>
  <section>
    <div class="mb-3 flex items-center justify-between gap-3">
      <h2 class="text-xl font-semibold text-highlighted">Letzte Runden</h2>
      <UButton :to="createRound.url()" size="lg" icon="i-lucide-plus" label="Neue Runde" />
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
      <RoundCard v-for="round in rounds" :key="round.id" :round="round">
        <time v-if="round.lastGameAt" :datetime="round.lastGameAt">
          {{ dateLabel(round.lastGameAt) }}
        </time>
      </RoundCard>
    </div>
  </section>
</template>
