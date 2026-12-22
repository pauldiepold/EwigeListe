<script setup lang="ts">
import { computed } from 'vue';
import { BADGE_STYLES, monthName } from '@/Components/Groups/badges';
import RecordHolders from '@/Components/Groups/RecordHolders.vue';
import { formatGames, formatNumber } from '@/Components/Players/statisticsFormat';
import ProfileLink from '@/Components/Ui/ProfileLink.vue';
import type { GroupMonth } from '@/types/groups-show';

const props = defineProps<{
  month: GroupMonth;
}>();

const title = computed(() => {
  const name = monthName(props.month.month);

  return props.month.year === new Date().getFullYear() ? name : `${name} ${props.month.year}`;
});

const summary = computed(() => {
  const { roundsCount, gamesCount } = props.month;

  return `${formatNumber(roundsCount)} ${roundsCount === 1 ? 'Runde' : 'Runden'}, ${formatGames(gamesCount)}`;
});

const highestPoints = computed(() =>
  Math.max(0, ...props.month.standings.map((standing) => standing.points)),
);

/** Balkenlänge im Verhältnis zum ersten Platz; Minuspunkte bekommen keinen Balken. */
function barWidth(points: number): string {
  return points > 0 ? `${(points / highestPoints.value) * 100}%` : '0';
}
</script>

<template>
  <section class="flex flex-col">
    <div class="mb-3 flex items-baseline justify-between gap-3">
      <h2 class="text-xl font-semibold text-highlighted">{{ title }}</h2>
      <span class="text-sm text-muted">{{ summary }}</span>
    </div>

    <div class="flex-1 overflow-hidden rounded-lg border border-default">
      <p class="px-3 pt-2.5 pb-1.5 text-xs text-muted">Punkte</p>
      <ol class="divide-y divide-default border-b border-default">
        <li
          v-for="standing in month.standings"
          :key="standing.playerId"
          class="flex h-12 items-center gap-2.5 px-3"
          :class="{ 'bg-primary/10': standing.isOwn }"
        >
          <span class="min-w-4 text-sm font-semibold text-muted tabular-nums">
            {{ standing.rank }}
          </span>
          <UAvatar
            :src="standing.avatarPath ?? undefined"
            :alt="standing.firstName"
            size="sm"
            class="shrink-0 bg-accented"
          />
          <ProfileLink
            :href="standing.path"
            :own="standing.isOwn"
            class="w-20 truncate font-semibold"
          >
            {{ standing.firstName }}
          </ProfileLink>
          <span class="min-w-0 flex-1" aria-hidden="true">
            <span
              class="block h-2 rounded-full"
              :class="standing.isOwn ? 'bg-primary' : 'bg-secondary'"
              :style="{ width: barWidth(standing.points) }"
            />
          </span>
          <span class="min-w-8 text-right font-bold text-highlighted tabular-nums">
            {{ formatNumber(standing.points) }}
          </span>
        </li>
      </ol>

      <dl class="space-y-2 p-3 text-sm text-toned">
        <div class="flex items-start gap-2.5">
          <dt class="flex flex-1 items-center gap-2.5">
            <UIcon
              :name="BADGE_STYLES.games.icon"
              class="size-4 shrink-0 text-muted"
              aria-hidden="true"
            />
            Meiste Spiele
          </dt>
          <dd class="text-right">
            <RecordHolders :holders="month.mostGames.holders" />
            <strong class="ml-1.5 font-semibold text-highlighted tabular-nums">{{
              formatNumber(month.mostGames.value)
            }}</strong>
          </dd>
        </div>
        <div v-if="month.previousWinner" class="flex items-start gap-2.5">
          <dt class="flex flex-1 items-center gap-2.5">
            <UIcon name="i-lucide-award" class="size-4 shrink-0 text-muted" aria-hidden="true" />
            {{ monthName(month.previousWinner.month) }} ging an
          </dt>
          <dd class="text-right">
            <RecordHolders :holders="[month.previousWinner]" />
            <strong class="ml-1.5 font-semibold text-highlighted tabular-nums">{{
              formatNumber(month.previousWinner.points)
            }}</strong>
            Punkte
          </dd>
        </div>
      </dl>
    </div>
  </section>
</template>
