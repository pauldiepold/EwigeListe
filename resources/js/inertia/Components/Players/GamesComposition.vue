<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber } from '@/Components/Players/statisticsFormat';

const props = defineProps<{
  normalGames: number;
  againstSolo: number;
  ownSoli: number;
}>();

const parts = computed(() => [
  { label: 'Normalspiele', count: props.normalGames, color: 'bg-secondary' },
  { label: 'gegen ein Solo', count: props.againstSolo, color: 'bg-(--ui-text-dimmed)' },
  { label: 'eigene Soli', count: props.ownSoli, color: 'bg-primary' },
]);
</script>

<template>
  <div class="space-y-2 text-sm">
    <div class="flex h-4 gap-0.5" aria-hidden="true">
      <template v-for="{ label, count, color } in parts" :key="label">
        <div
          v-if="count > 0"
          class="min-w-1 rounded-sm"
          :class="color"
          :style="{ flexGrow: count }"
        />
      </template>
    </div>
    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
      <li v-for="{ label, count, color } in parts" :key="label" class="flex items-center gap-1.5">
        <span class="size-2.5 rounded-xs" :class="color" aria-hidden="true" />
        {{ label }}{{ ' ' }}
        <strong class="text-highlighted">{{ formatNumber(count) }}</strong>
      </li>
    </ul>
  </div>
</template>
