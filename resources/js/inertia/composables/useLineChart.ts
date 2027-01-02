import { computed, inject, onBeforeUnmount, ref, watch, type Ref } from 'vue';
import Chart from 'chart.js/auto';
import { dateAxisTicks } from '@/composables/dateAxisTicks';
import { inertiaColorModeKey } from '@/composables/inertiaColorMode';
import type { LineChartSeries } from '@/types/charts';

function chartPalette(isDark: boolean): {
  borderColor: string;
  fillColor: string;
  tickColor: string;
  gridColor: string;
} {
  if (isDark) {
    return {
      borderColor: '#f4a574',
      fillColor: 'rgba(227, 114, 34, 0.22)',
      tickColor: '#94a3b8',
      gridColor: 'rgba(148, 163, 184, 0.18)',
    };
  }

  return {
    borderColor: '#E37222',
    fillColor: 'rgba(244, 158, 98, 0.35)',
    tickColor: '#475569',
    gridColor: 'rgba(100, 116, 139, 0.2)',
  };
}

/**
 * Rendert ein Zeitreihen-Chart aus servergelieferten Daten (Inertia-Prop).
 */
export function useLineChart(
  canvasRef: Ref<HTMLCanvasElement | null>,
  series: Ref<LineChartSeries | null | undefined>,
): {
  error: Ref<string | null>;
} {
  const colorMode = inject(inertiaColorModeKey);
  if (colorMode === undefined) {
    throw new Error('useLineChart: Farbmodus fehlt — Seite muss in AppLayout liegen.');
  }
  const isDark = computed(() => colorMode.value === 'dark');
  const error = ref<string | null>(null);
  let chart: Chart | null = null;
  let lastPayload: LineChartSeries | null = null;

  const destroyChart = (): void => {
    if (chart) {
      chart.destroy();
      chart = null;
    }
  };

  const renderFromPayload = (data: LineChartSeries, animate: boolean): void => {
    error.value = null;

    if (!canvasRef.value) {
      return;
    }

    try {
      const palette = chartPalette(isDark.value);
      const dateTicks = dateAxisTicks(data.labels);

      destroyChart();

      Chart.defaults.font.family = '"Open Sans Variable"';

      chart = new Chart(canvasRef.value, {
        type: 'line',
        data: {
          labels: data.labels,
          datasets: [
            {
              borderColor: palette.borderColor,
              backgroundColor: palette.fillColor,
              data: data.values,
            },
          ],
        },
        options: {
          animation: animate
            ? {
                duration: 900,
                easing: 'easeOutQuart',
              }
            : false,
          maintainAspectRatio: false,
          scales: {
            x: {
              afterBuildTicks: (axis) => {
                if (dateTicks) {
                  axis.ticks = dateTicks.map(({ index }) => ({ value: index }));
                }
              },
              ticks: {
                maxTicksLimit: 10,
                maxRotation: 0,
                callback: (value) =>
                  dateTicks?.find(({ index }) => index === value)?.label ??
                  data.labels[Number(value)],
                color: palette.tickColor,
              },
              grid: {
                color: palette.gridColor,
              },
              border: {
                color: palette.gridColor,
              },
            },
            y: {
              ticks: {
                color: palette.tickColor,
              },
              grid: {
                color: palette.gridColor,
              },
              border: {
                color: palette.gridColor,
              },
            },
          },
          plugins: {
            tooltip: {
              mode: 'index',
              intersect: false,
            },
            legend: {
              display: false,
            },
          },
          elements: {
            point: {
              radius: 0,
              hitRadius: 10,
            },
            line: {
              fill: true,
              tension: 0.2,
              borderWidth: 1.1,
            },
          },
        },
      });

      lastPayload = data;
    } catch {
      error.value = 'Das Chart konnte nicht dargestellt werden.';
      lastPayload = null;
      destroyChart();
    }
  };

  watch(
    [canvasRef, series],
    ([canvas, data]) => {
      if (!canvas || data == null) {
        return;
      }

      renderFromPayload(data, true);
    },
    { immediate: true, deep: true },
  );

  watch(isDark, () => {
    if (lastPayload) {
      renderFromPayload(lastPayload, false);
    }
  });

  onBeforeUnmount(() => {
    destroyChart();
  });

  return {
    error,
  };
}
