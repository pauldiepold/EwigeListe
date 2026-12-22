<script setup lang="ts">
import { computed } from 'vue';
import { WhenVisible } from '@inertiajs/vue3';
import PersonBalances from '@/Components/Players/PersonBalances.vue';
import StatisticsCard from '@/Components/Players/StatisticsCard.vue';
import StatisticsTile from '@/Components/Players/StatisticsTile.vue';
import { formatNumber, formatPercent, formatSigned } from '@/Components/Players/statisticsFormat';
import type { PersonBalance, TableStatistics } from '@/types/players-show';

const props = defineProps<{
  statistics?: TableStatistics;
  firstName: string;
  isOwnProfile: boolean;
}>();

const titles = computed(() =>
  props.isOwnProfile
    ? { duos: 'Wer carried dich?', pointFlows: 'Wo sind meine Punkte?' }
    : {
        duos: `Wer carried ${props.firstName}?`,
        pointFlows: `Wo sind die Punkte von ${props.firstName}?`,
      },
);

function profileHref(person: PersonBalance | undefined): string | undefined {
  return person && `${person.path}#am-tisch`;
}

function balanceHint(person: PersonBalance | undefined, suffix: string): string | null {
  if (person === undefined) {
    return null;
  }
  const balance = person.plus - person.minus;
  return `${formatSigned(balance, Number.isInteger(balance) ? 0 : 1)} ${suffix}`;
}
</script>

<template>
  <WhenVisible data="tableStatistics">
    <template #fallback>
      <p class="text-muted" role="status">Statistiken werden geladen …</p>
    </template>

    <div v-if="statistics" class="space-y-4">
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatisticsTile label="Runden" :value="formatNumber(statistics.rounds.total)" />
        <StatisticsTile
          label="Runden gewonnen"
          :value="formatNumber(statistics.rounds.won)"
          :hints="[
            statistics.rounds.total > 0
              ? `${formatPercent((statistics.rounds.won / statistics.rounds.total) * 100)} aller Runden`
              : null,
          ]"
        />
        <StatisticsTile
          label="Bestes Duo mit"
          :value="statistics.duos[0]?.name ?? '–'"
          :href="profileHref(statistics.duos[0])"
          :hints="[balanceHint(statistics.duos[0], 'Punkte zusammen')]"
        />
        <StatisticsTile
          label="Meiste Punkte von"
          :value="statistics.pointFlows[0]?.name ?? '–'"
          :href="profileHref(statistics.pointFlows[0])"
          :hints="[balanceHint(statistics.pointFlows[0], 'Punkte im Saldo')]"
        />
      </div>
      <p class="text-xs text-muted">
        Eine Runde gewinnt, wer darin die meisten Punkte macht, bei Gleichstand alle vorn. Runden
        von heute zählen ab morgen.
      </p>

      <div class="grid items-start gap-4 lg:grid-cols-2">
        <StatisticsCard :title="titles.duos">
          <template v-if="statistics.duos.length > 0">
            <p class="text-sm text-muted">Punkte aus gemeinsamen Normalspielen ohne Fehlspiele.</p>
            <PersonBalances
              :balances="statistics.duos"
              plus-label="gewonnen"
              minus-label="verloren"
            />
          </template>
          <p class="text-xs text-muted">
            {{ statistics.duos.length > 0 ? 'Ab' : 'Erscheint ab' }}
            {{ statistics.minimumGames }} gemeinsamen Normalspielen.
          </p>
        </StatisticsCard>

        <StatisticsCard :title="titles.pointFlows">
          <p class="text-sm text-muted">Punkte, die in Spielen gegeneinander geflossen sind.</p>
          <PersonBalances
            :balances="statistics.pointFlows"
            :others="statistics.otherPointFlows"
            plus-label="bekommen"
            minus-label="abgegeben"
          />
          <p class="text-xs text-muted">
            Einzeln ab {{ statistics.minimumGames }} Spielen gegeneinander. Alle Salden zusammen
            ergeben den Punktestand.
          </p>
        </StatisticsCard>
      </div>
    </div>
  </WhenVisible>
</template>
