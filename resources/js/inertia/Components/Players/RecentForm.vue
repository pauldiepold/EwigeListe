<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  /** Gewonnen oder nicht, das neueste Spiel am Ende. */
  results: boolean[];
}>();

const won = computed(() => props.results.filter(Boolean).length);
</script>

<template>
  <div class="space-y-1.5 text-sm">
    <p>
      <span class="text-toned">Letzte {{ results.length }} Spiele:</span>{{ ' ' }}
      <span class="font-semibold text-highlighted">{{ won }} gewonnen</span>
    </p>
    <!-- 20 Spalten, damit alle Spiele auch am Handy in einer Zeile stehen. -->
    <div class="grid max-w-md grid-cols-20 gap-1" aria-hidden="true">
      <span
        v-for="(isWon, index) in results"
        :key="index"
        class="aspect-square rounded-sm"
        :class="isWon ? 'bg-won' : 'bg-lost'"
      />
    </div>
    <p class="text-xs text-muted" aria-hidden="true">Neuestes Spiel rechts</p>
  </div>
</template>
