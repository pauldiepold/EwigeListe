<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber, formatSigned } from '@/Components/Players/statisticsFormat';

const props = defineProps<{
  fromWins: number;
  fromLosses: number;
}>();

/** Die Siege führen von null nach oben, die Niederlagen von dort zurück bis zum Punktestand. */
const rows = computed(() => {
  const total = props.fromWins + props.fromLosses;
  return [
    {
      label: 'Siege',
      value: formatSigned(props.fromWins),
      from: 0,
      to: props.fromWins,
      color: 'bg-won',
    },
    {
      label: 'Niederlagen',
      value: formatSigned(props.fromLosses),
      from: total,
      to: props.fromWins,
      color: 'bg-lost',
    },
    {
      label: 'Punktestand',
      value: formatNumber(total),
      from: Math.min(0, total),
      to: Math.max(0, total),
      color: 'bg-secondary',
    },
  ];
});

const lowest = computed(() => Math.min(0, props.fromWins + props.fromLosses));
const span = computed(() => Math.max(props.fromWins - lowest.value, 1));

function share(points: number): string {
  return `${(points / span.value) * 100}%`;
}
</script>

<template>
  <dl class="space-y-3 text-sm">
    <div
      v-for="{ label, value, from, to, color } in rows"
      :key="label"
      class="grid grid-cols-[6.5rem_1fr_3.5rem] items-center gap-3"
    >
      <dt class="text-toned">{{ label }}</dt>
      <dd class="order-last text-right font-semibold text-highlighted tabular-nums">{{ value }}</dd>
      <dd class="relative h-4" aria-hidden="true">
        <span
          v-if="from !== to"
          class="absolute inset-y-0 min-w-0.5 rounded-sm"
          :class="color"
          :style="{ left: share(from - lowest), width: share(to - from) }"
        />
        <span
          v-if="lowest < 0"
          class="absolute -inset-y-1.5 border-l border-accented"
          :style="{ left: share(-lowest) }"
        />
      </dd>
    </div>
  </dl>
</template>
