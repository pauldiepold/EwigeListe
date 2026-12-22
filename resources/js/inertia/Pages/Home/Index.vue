<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CurrentRoundsSection from '@/Components/Home/CurrentRoundsSection.vue';
import GamesSection from '@/Components/Home/GamesSection.vue';
import GuestWelcome from '@/Components/Home/GuestWelcome.vue';
import LastRoundsSection from '@/Components/Home/LastRoundsSection.vue';
import MonthSection from '@/Components/Home/MonthSection.vue';
import RecordsSection from '@/Components/Home/RecordsSection.vue';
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
        <GamesSection :stats="group.stats" :chart-data="homeGamesChart" class="min-w-0" />
      </div>

      <RecordsSection v-if="group.records.length > 0" :records="group.records" />
    </div>
  </AppLayout>
</template>
