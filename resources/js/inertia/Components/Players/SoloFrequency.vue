<script setup lang="ts">
import { formatNumber } from '@/Components/Players/statisticsFormat';

defineProps<{
  gamesPerSolo: number;
}>();

/** Darüber werden die Punkte unübersichtlich, dann genügt der Satz. */
const MAX_DOTS = 80;
</script>

<template>
  <div class="space-y-2 text-sm">
    <p v-if="gamesPerSolo > 1">
      Jedes <strong class="text-highlighted">{{ formatNumber(gamesPerSolo) }}. Spiel</strong> ist
      ein eigenes Solo.
    </p>
    <p v-else>Fast jedes Spiel ist ein eigenes Solo.</p>
    <div
      v-if="gamesPerSolo > 1 && gamesPerSolo <= MAX_DOTS"
      class="flex flex-wrap gap-1"
      aria-hidden="true"
    >
      <span
        v-for="game in gamesPerSolo"
        :key="game"
        class="size-3.5 rounded-full"
        :class="game === gamesPerSolo ? 'bg-primary' : 'bg-accented'"
      />
    </div>
  </div>
</template>
