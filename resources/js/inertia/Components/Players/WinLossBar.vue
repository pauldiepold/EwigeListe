<script setup lang="ts">
import { formatGames, formatNumber, formatPercent } from '@/Components/Players/statisticsFormat';
import type { WinLossBalance } from '@/types/players-show';

defineProps<{
  label: string;
  balance: WinLossBalance;
  /** Durchschnittliche Gewinnrate der Liste in Prozent. */
  listAverage?: number | null;
}>();
</script>

<template>
  <div class="space-y-1.5 text-sm">
    <div class="flex items-baseline justify-between gap-4">
      <p>
        <span class="font-semibold text-highlighted">{{ label }}</span
        >{{ ' ' }}
        <span class="whitespace-nowrap text-muted">{{ formatGames(balance.total) }}</span>
      </p>
      <p v-if="balance.total > 0" class="font-semibold text-highlighted">
        <span class="sr-only">Gewinnrate: </span>{{ formatPercent(balance.winrate) }}
      </p>
    </div>

    <template v-if="balance.total > 0">
      <div class="relative flex h-4 gap-0.5" aria-hidden="true">
        <div
          v-if="balance.won > 0"
          class="min-w-1 rounded-sm bg-won"
          :style="{ flexGrow: balance.won }"
        />
        <div
          v-if="balance.lost > 0"
          class="min-w-1 rounded-sm bg-lost"
          :style="{ flexGrow: balance.lost }"
        />
        <span
          class="absolute -inset-y-1 left-1/2 border-l-2 border-dashed border-(--ui-text-highlighted)"
        />
        <span
          v-if="listAverage != null"
          class="absolute -inset-y-1.5 w-1 -translate-x-1/2 rounded-full bg-inverted ring-2 ring-(--ui-bg)"
          :style="{ left: `${listAverage}%` }"
        />
      </div>
      <div class="flex justify-between gap-4 text-xs text-muted">
        <span>{{ formatNumber(balance.won) }} gewonnen</span>
        <span v-if="listAverage != null">Schnitt {{ formatPercent(listAverage) }}</span>
        <span>{{ formatNumber(balance.lost) }} verloren</span>
      </div>
    </template>
  </div>
</template>
