<script setup lang="ts">
import type { ProfileRecord } from '@/types/players-show';

defineProps<{
  label: string;
  streak: ProfileRecord;
  result: 'won' | 'lost';
}>();
</script>

<template>
  <div class="space-y-1.5 text-sm">
    <p>
      <span class="text-toned">{{ label }}:</span>{{ ' ' }}
      <span class="font-semibold text-highlighted">{{ streak.value }}</span>
      <span v-if="streak.period" class="text-xs text-muted"> ({{ streak.period }})</span>
    </p>
    <div class="flex flex-wrap gap-1" aria-hidden="true">
      <span
        v-for="game in streak.value"
        :key="game"
        class="size-3.5 rounded-sm"
        :class="result === 'won' ? 'bg-won' : 'bg-lost'"
      />
    </div>
  </div>
</template>
