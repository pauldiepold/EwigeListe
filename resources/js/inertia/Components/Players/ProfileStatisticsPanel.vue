<script setup lang="ts">
import { computed } from 'vue';
import { BADGE_TYPES } from '@/Components/Groups/badges';
import GamesComposition from '@/Components/Players/GamesComposition.vue';
import ListDistributions from '@/Components/Players/ListDistributions.vue';
import PointsAverages from '@/Components/Players/PointsAverages.vue';
import PointsOrigin from '@/Components/Players/PointsOrigin.vue';
import PointsRange from '@/Components/Players/PointsRange.vue';
import RecentForm from '@/Components/Players/RecentForm.vue';
import SoloFrequency from '@/Components/Players/SoloFrequency.vue';
import StatisticsCard from '@/Components/Players/StatisticsCard.vue';
import StatisticsTile from '@/Components/Players/StatisticsTile.vue';
import StreakSquares from '@/Components/Players/StreakSquares.vue';
import WinLossBar from '@/Components/Players/WinLossBar.vue';
import {
  formatGames,
  formatNumber,
  formatPercent,
  formatSigned,
} from '@/Components/Players/statisticsFormat';
import type { BadgeType, BadgeYear } from '@/types/groups-show';
import type { ListComparison, PlayedGames, ProfileStatistics } from '@/types/players-show';

const props = defineProps<{
  profile: ProfileStatistics;
  playedGames: PlayedGames | null;
  /** Nur gesetzt, wenn der Vergleich mit der Liste eingeschaltet ist. */
  listComparison: ListComparison | null;
  firstName: string;
  badges: BadgeYear[];
  badgeCount: number;
}>();

const figures = computed(() => props.profile.statistics);

const pointsHint = computed(() => {
  const points = figures.value?.points.thisMonth ?? 0;
  return points === 0 ? null : `${formatSigned(points)} in diesem Monat`;
});

const gamesHints = computed(() => {
  const { thisMonth = 0, perDay = null } = figures.value?.games ?? {};
  return [
    thisMonth > 0 ? `${formatNumber(thisMonth)} in diesem Monat` : null,
    perDay === null ? null : `${formatNumber(perDay, 2)} pro Tag`,
  ];
});

const averages = computed(() => {
  if (figures.value === null) {
    return [];
  }
  const { points, soli } = figures.value;
  return [
    { label: 'pro Sieg', value: points.perWin },
    { label: 'pro Niederlage', value: points.perLoss },
    { label: 'pro Spiel', value: points.perGame },
    ...(soli.total > 0 ? [{ label: 'pro Solo', value: soli.pointsPerSolo }] : []),
  ];
});

function rankHint(key: keyof ListComparison['ranks']): string | null {
  const comparison = props.listComparison;
  return comparison && `Platz ${comparison.ranks[key]} von ${comparison.size}`;
}

function badgesOfType(type: BadgeType): number {
  return props.badges.flatMap((year) => year.months).filter((month) => month[type] !== null).length;
}
</script>

<template>
  <div class="space-y-4">
    <template v-if="figures">
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatisticsTile
          label="Punktestand"
          :value="formatNumber(figures.points.total)"
          :hints="[rankHint('points'), pointsHint]"
        />
        <StatisticsTile
          label="Spiele"
          :value="formatNumber(figures.games.total)"
          :hints="[rankHint('games'), ...gamesHints]"
        />
        <StatisticsTile
          label="Gewinnrate"
          :value="formatPercent(figures.games.winrate)"
          :hints="[
            rankHint('winrate'),
            `${formatNumber(figures.games.won)} von ${formatNumber(figures.games.total)} gewonnen`,
          ]"
        />
        <StatisticsTile label="Abzeichen" :value="formatNumber(badgeCount)">
          <ul v-if="badgeCount > 0" class="mt-1 space-y-0.5 text-xs text-muted">
            <li v-for="type in BADGE_TYPES" :key="type.key" class="flex items-center gap-1.5">
              <UIcon :name="type.icon" class="size-4" :class="type.iconClass" aria-hidden="true" />
              {{ badgesOfType(type.key) }}× {{ type.label }}
            </li>
          </ul>
        </StatisticsTile>
      </div>

      <div class="grid gap-4 lg:grid-cols-2">
        <StatisticsCard title="Bilanz">
          <template #aside>
            <div class="flex flex-wrap gap-x-4 text-xs text-muted">
              <span v-if="listComparison" class="flex items-center gap-1.5">
                <span class="h-3 w-1 rounded-full bg-inverted" aria-hidden="true" />Schnitt der
                Liste
              </span>
              <span class="flex items-center gap-1.5">
                <span
                  class="h-3 border-l-2 border-dashed border-(--ui-text-highlighted)"
                  aria-hidden="true"
                />50 %
              </span>
            </div>
          </template>
          <WinLossBar
            label="Alle Spiele"
            :balance="figures.games"
            :list-average="listComparison?.averages.games"
          />
          <WinLossBar
            label="Normalspiele"
            :balance="figures.normalGames"
            :list-average="listComparison?.averages.normalGames"
          />
          <WinLossBar
            v-if="figures.againstSolo"
            label="Gegen ein Solo"
            :balance="figures.againstSolo"
            :list-average="listComparison?.averages.againstSolo"
          />
          <WinLossBar
            label="Eigene Soli"
            :balance="figures.soli"
            :list-average="listComparison?.averages.soli"
          />
          <template v-if="playedGames && playedGames.recentResults.length > 0">
            <h3 class="pt-1 text-sm font-semibold text-highlighted">Aktuelle Form</h3>
            <RecentForm :results="playedGames.recentResults" />
          </template>
          <h3 class="pt-1 text-sm font-semibold text-highlighted">Längste Strähnen</h3>
          <StreakSquares label="Siege am Stück" :streak="figures.records.winStreak" result="won" />
          <StreakSquares
            label="Niederlagen am Stück"
            :streak="figures.records.loseStreak"
            result="lost"
          />
        </StatisticsCard>

        <StatisticsCard title="Punkte">
          <template v-if="playedGames">
            <h3 class="text-sm font-semibold text-highlighted">So kommt der Stand zustande</h3>
            <PointsOrigin
              :from-wins="playedGames.pointsFromWins"
              :from-losses="playedGames.pointsFromLosses"
            />
          </template>
          <h3 class="text-sm font-semibold text-highlighted">Im Schnitt</h3>
          <PointsAverages :averages="averages" />
          <h3 class="pt-1 text-sm font-semibold text-highlighted">Spanne</h3>
          <PointsRange
            :lowest="figures.records.lowestPoints"
            :highest="figures.records.highestPoints"
            :current="figures.points.total"
          />
        </StatisticsCard>

        <StatisticsCard v-if="listComparison" title="Platz in der Liste" class="lg:col-span-2">
          <ListDistributions :comparison="listComparison" :first-name="firstName" />
        </StatisticsCard>

        <StatisticsCard title="Soli">
          <template v-if="figures.soli.total > 0">
            <SoloFrequency
              v-if="figures.soli.gamesPerSolo !== null"
              :games-per-solo="figures.soli.gamesPerSolo"
            />
            <div class="grid grid-cols-2 gap-3">
              <StatisticsTile label="Gespielte Soli" :value="formatNumber(figures.soli.total)" />
              <StatisticsTile
                label="Punkte durch Soli"
                :value="formatSigned(figures.soli.points)"
              />
            </div>
          </template>
          <p v-else class="text-sm text-muted">Noch kein eigenes Solo gespielt.</p>
          <template v-if="figures.againstSolo">
            <h3 class="pt-1 text-sm font-semibold text-highlighted">Aufteilung aller Spiele</h3>
            <GamesComposition
              :normal-games="figures.normalGames.total"
              :against-solo="figures.againstSolo.total"
              :own-soli="figures.soli.total"
            />
          </template>
        </StatisticsCard>

        <StatisticsCard title="Meiste Spiele">
          <div class="grid grid-cols-2 gap-3">
            <StatisticsTile
              label="An einem Tag"
              :value="formatNumber(figures.records.mostGamesDay.value)"
              :hints="[figures.records.mostGamesDay.period]"
            />
            <StatisticsTile
              label="In einem Monat"
              :value="formatNumber(figures.records.mostGamesMonth.value)"
              :hints="[figures.records.mostGamesMonth.period]"
            />
          </div>
        </StatisticsCard>

        <StatisticsCard title="Eingetragene Spiele">
          <div class="space-y-2 text-sm">
            <p>
              <strong class="text-highlighted">{{
                formatGames(figures.gamesCreated.total)
              }}</strong>
              eingetragen<template v-if="figures.gamesCreated.rate !== null"
                >, das entspricht
                <strong class="text-highlighted">{{
                  formatPercent(figures.gamesCreated.rate)
                }}</strong>
                der eigenen Spiele</template
              >.
            </p>
            <div
              v-if="figures.gamesCreated.rate !== null"
              class="h-2 overflow-hidden rounded-full bg-accented"
              aria-hidden="true"
            >
              <div
                class="h-full rounded-full bg-secondary"
                :style="{ width: `${Math.min(figures.gamesCreated.rate, 100)}%` }"
              />
            </div>
            <p class="text-xs text-muted">Eingetragene Spiele inklusive Mehrspielerrunden.</p>
          </div>
        </StatisticsCard>

        <StatisticsCard v-if="profile.opportunityCosts" title="Opportunitätskosten">
          <dl class="grid grid-cols-2 gap-4 text-sm">
            <div v-for="row in profile.opportunityCosts" :key="row.label">
              <dt class="text-xs text-muted">{{ row.label }}</dt>
              <dd class="text-lg font-semibold text-highlighted">{{ row.value }}</dd>
            </div>
          </dl>
        </StatisticsCard>
      </div>
    </template>
    <p v-else class="text-lg text-toned">Statistiken werden ab dem 10. Spiel angezeigt.</p>
  </div>
</template>
