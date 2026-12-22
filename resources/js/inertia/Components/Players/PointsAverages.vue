<script setup lang="ts">
import { computed } from 'vue';
import { formatSigned } from '@/Components/Players/statisticsFormat';

const props = defineProps<{
  averages: Array<{ label: string; value: number | null }>;
}>();

/** Alle Balken teilen eine Skala, sonst wären ihre Längen nicht vergleichbar. */
const largestAmount = computed(() =>
  Math.max(...props.averages.map(({ value }) => Math.abs(value ?? 0)), 1),
);

function barStyle(value: number): Record<string, string> {
  const width = `${(Math.abs(value) / largestAmount.value) * 50}%`;
  return value < 0 ? { right: '50%', width } : { left: '50%', width };
}
</script>

<template>
  <dl class="space-y-3 text-sm">
    <div
      v-for="{ label, value } in averages"
      :key="label"
      class="grid grid-cols-[6.5rem_1fr_3.5rem] items-center gap-3"
    >
      <dt class="text-toned">{{ label }}</dt>
      <dd class="order-last text-right font-semibold text-highlighted tabular-nums">
        {{ formatSigned(value, 2) }}
      </dd>
      <dd class="relative h-4" aria-hidden="true">
        <span
          v-if="value"
          class="absolute inset-y-0 min-w-0.5"
          :class="value < 0 ? 'rounded-l-sm bg-lost' : 'rounded-r-sm bg-won'"
          :style="barStyle(value)"
        />
        <span class="absolute -inset-y-1.5 left-1/2 border-l border-accented" />
      </dd>
    </div>
  </dl>
</template>
