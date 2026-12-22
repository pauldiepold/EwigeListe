<script setup lang="ts">
import { onMounted, ref, toRef } from 'vue';
import { useLineChart } from '@/composables/useLineChart';
import type { LineChartSeries } from '@/types/charts';

const props = defineProps<{
  series: LineChartSeries;
  /** Ohne eigenen Rahmen und niedriger, für den Einsatz in einer Karte. */
  embedded?: boolean;
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
const { error } = useLineChart(canvasRef, toRef(props, 'series'));

/** Sanftes Einblenden nach dem Deferred-Load (unabhängig von Chart.js). */
const surfaceEntered = ref(false);

onMounted(() => {
  requestAnimationFrame(() => {
    surfaceEntered.value = true;
  });
});
</script>

<template>
  <div :class="{ 'mx-auto max-w-3xl rounded border border-default bg-elevated p-4': !embedded }">
    <p v-if="error" class="mb-3 text-sm text-error">{{ error }}</p>
    <div
      class="transition-[opacity,transform] duration-700 ease-out motion-reduce:transition-none"
      :class="[
        embedded ? 'h-48' : 'h-[360px]',
        surfaceEntered ? 'translate-y-0 opacity-100' : 'translate-y-2 opacity-0',
      ]"
    >
      <canvas ref="canvasRef" />
    </div>
  </div>
</template>
