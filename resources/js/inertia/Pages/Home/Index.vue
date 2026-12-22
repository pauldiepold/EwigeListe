<script setup lang="ts">
import { computed } from 'vue';
import { Deferred, Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import GamesChart from '@/Components/Groups/GamesChart.vue';
import GamesChartLoading from '@/Components/Groups/GamesChartLoading.vue';
import CurrentRoundsSection from '@/Components/Home/CurrentRoundsSection.vue';
import GamesSection from '@/Components/Groups/GamesSection.vue';
import GuestWelcome from '@/Components/Home/GuestWelcome.vue';
import LastRoundsSection from '@/Components/Home/LastRoundsSection.vue';
import MonthSection from '@/Components/Groups/MonthSection.vue';
import RecordsSection from '@/Components/Groups/RecordsSection.vue';
import { ewigeListe } from '@/routes';
import type { HomeProps } from '@/types/home';

defineProps<HomeProps>();

const page = usePage();
const isAuthenticated = computed(() => page.props.auth.user !== null);
</script>

<template>
  <Head title="Startseite" />

  <AppLayout>
    <div class="space-y-8">
      <GuestWelcome v-if="!isAuthenticated" />
      <CurrentRoundsSection v-if="currentRounds.length > 0" :rounds="currentRounds" />
      <LastRoundsSection v-else-if="lastRounds.length > 0" :rounds="lastRounds" />

      <div class="grid gap-8 md:gap-4" :class="{ 'md:grid-cols-[3fr_5fr]': month }">
        <MonthSection v-if="month" :month="month" />
        <GamesSection :stats="group.stats" class="min-w-0">
          <Deferred data="homeGamesChart">
            <template #fallback>
              <GamesChartLoading embedded />
            </template>

            <GamesChart v-if="homeGamesChart" :chart-data="homeGamesChart" embedded />
          </Deferred>
        </GamesSection>
      </div>

      <RecordsSection v-if="group.records.length > 0" :records="group.records">
        <template v-if="isAuthenticated" #aside>
          <Link
            :href="ewigeListe.url()"
            class="flex items-center gap-0.5 text-sm font-semibold text-toned hover:text-highlighted"
          >
            Ewige Liste
            <UIcon name="i-lucide-chevron-right" class="size-4" aria-hidden="true" />
          </Link>
        </template>
      </RecordsSection>
    </div>
  </AppLayout>
</template>
