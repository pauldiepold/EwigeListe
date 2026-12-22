<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber } from '@/Components/Players/statisticsFormat';
import type { ProfileRecord } from '@/types/players-show';

const props = defineProps<{
  lowest: ProfileRecord;
  highest: ProfileRecord;
  current: number;
}>();

/** Die Null liegt immer in der Spanne, weil jeder Punkteverlauf dort beginnt. */
const span = computed(() => Math.max(props.highest.value - props.lowest.value, 1));

function position(value: number): string {
  const share = ((value - props.lowest.value) / span.value) * 100;
  return `${Math.min(100, Math.max(0, share))}%`;
}

/** Nah am Rand beginnt oder endet die Beschriftung an der Marke, damit sie nicht übersteht. */
const currentLabelShift = computed(() => {
  const share = (props.current - props.lowest.value) / span.value;
  if (share < 0.15) {
    return 'translateX(0)';
  }
  return share > 0.85 ? 'translateX(-100%)' : 'translateX(-50%)';
});
</script>

<template>
  <div class="space-y-2 text-sm">
    <p class="relative h-5" aria-hidden="true">
      <span
        class="absolute whitespace-nowrap font-semibold text-highlighted"
        :style="{ left: position(current), transform: currentLabelShift }"
        >jetzt {{ formatNumber(current) }}</span
      >
    </p>
    <div class="mx-1.5" aria-hidden="true">
      <div class="relative h-2 rounded-full bg-accented">
        <span
          class="absolute -inset-y-1 border-l border-(--ui-text-muted)"
          :style="{ left: position(0) }"
        />
        <span
          class="absolute top-1/2 left-0 size-3 -translate-1/2 rounded-full bg-lost ring-2 ring-(--ui-bg)"
        />
        <span
          class="absolute top-1/2 left-full size-3 -translate-1/2 rounded-full bg-won ring-2 ring-(--ui-bg)"
        />
        <span
          class="absolute top-1/2 h-5 w-1 -translate-1/2 rounded-full bg-inverted ring-2 ring-(--ui-bg)"
          :style="{ left: position(current) }"
        />
      </div>
    </div>
    <p v-if="lowest.value < 0 && highest.value > 0" class="relative mx-1.5 h-4" aria-hidden="true">
      <span class="absolute -translate-x-1/2 text-xs text-muted" :style="{ left: position(0) }"
        >0</span
      >
    </p>
    <dl class="flex justify-between gap-4">
      <div>
        <dt class="text-xs text-muted">Niedrigste Punktzahl</dt>
        <dd class="font-semibold text-highlighted">{{ formatNumber(lowest.value) }}</dd>
        <dd v-if="lowest.period" class="text-xs text-muted">{{ lowest.period }}</dd>
      </div>
      <div class="text-right">
        <dt class="text-xs text-muted">Höchste Punktzahl</dt>
        <dd class="font-semibold text-highlighted">{{ formatNumber(highest.value) }}</dd>
        <dd v-if="highest.period" class="text-xs text-muted">{{ highest.period }}</dd>
      </div>
    </dl>
  </div>
</template>
