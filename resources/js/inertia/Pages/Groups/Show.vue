<script setup lang="ts">
import { computed } from 'vue';
import { Head, WhenVisible } from '@inertiajs/vue3';
import type { ButtonProps } from '@nuxt/ui';
import AppLayout from '@/Layouts/AppLayout.vue';
import GamesChart from '@/Components/Groups/GamesChart.vue';
import GamesChartLoading from '@/Components/Groups/GamesChartLoading.vue';
import GamesSection from '@/Components/Groups/GamesSection.vue';
import GroupAdminPanel from '@/Components/Groups/GroupAdminPanel.vue';
import GroupBadges from '@/Components/Groups/GroupBadges.vue';
import GroupMembersPanel from '@/Components/Groups/GroupMembersPanel.vue';
import MonthSection from '@/Components/Groups/MonthSection.vue';
import RecordsSection from '@/Components/Groups/RecordsSection.vue';
import RoundArchive from '@/Components/Rounds/RoundArchive.vue';
import { useRoundArchiveVisit } from '@/composables/useRoundArchiveVisit';
import { EWIGE_LISTE } from '@/composables/useRoundListSelection';
import { useTabInUrlHash } from '@/composables/useTabInUrlHash';
import { index as groupsIndex, show as showGroup } from '@/routes/groups';
import type { GroupShowProps } from '@/types/groups-show';

const props = defineProps<GroupShowProps>();

const title = computed(() =>
  props.group.id === EWIGE_LISTE.id ? props.group.name : `Liste - ${props.group.name}`,
);

const headerLinks: ButtonProps[] = [
  {
    to: groupsIndex.url(),
    label: 'Liste wechseln',
    icon: 'i-lucide-arrow-left-right',
    color: 'neutral',
    variant: 'subtle',
    size: 'sm',
  },
];

const tabs = computed(() => [
  { label: 'Mitglieder', icon: 'i-lucide-users', value: 'mitglieder' },
  ...(props.statistics.records.length > 0
    ? [{ label: 'Statistiken', icon: 'i-lucide-chart-area', value: 'statistiken' }]
    : []),
  ...(props.badges.length > 0
    ? [{ label: 'Abzeichen', icon: 'i-lucide-award', value: 'abzeichen' }]
    : []),
  { label: 'Rundenarchiv', icon: 'i-lucide-history', value: 'rundenarchiv' },
  ...(props.canClose ? [{ label: 'Admin', icon: 'i-lucide-settings', value: 'admin' }] : []),
]);

const activeTab = useTabInUrlHash(tabs, 'mitglieder', 'Groups/Show');

const { onArchivePageChange, onArchiveSortChange } = useRoundArchiveVisit(
  () => props.archiveSort,
  (query) => showGroup.url(props.group.id, { query }),
);
</script>

<template>
  <Head :title="title" />

  <AppLayout :title="title" :header-links="headerLinks">
    <div class="mx-auto w-full max-w-5xl space-y-4">
      <UBadge
        v-if="group.closed"
        color="neutral"
        variant="subtle"
        icon="i-lucide-lock"
        label="Geschlossen"
      />

      <UTabs v-model="activeTab" :items="tabs" :content="false" class="w-full" />

      <GroupMembersPanel
        v-if="activeTab === 'mitglieder'"
        :group-id="group.id"
        :members="members"
        :can-join="canJoin"
        :can-leave="canLeave"
      />

      <div v-else-if="activeTab === 'statistiken'" class="space-y-8 pt-2">
        <div
          class="grid gap-8 md:gap-4"
          :class="{ 'md:grid-cols-[3fr_5fr]': month, 'items-start': !hasGamesChart }"
        >
          <MonthSection v-if="month" :month="month" />
          <GamesSection :stats="statistics.stats" class="min-w-0">
            <template v-if="hasGamesChart" #default>
              <WhenVisible data="gamesChart">
                <template #fallback>
                  <GamesChartLoading embedded />
                </template>

                <GamesChart v-if="gamesChart" :chart-data="gamesChart" embedded />
              </WhenVisible>
            </template>
          </GamesSection>
        </div>

        <RecordsSection :records="statistics.records" />
      </div>

      <GroupBadges v-else-if="activeTab === 'abzeichen'" :badges="badges" />

      <RoundArchive
        v-else-if="activeTab === 'rundenarchiv'"
        :rounds="rounds"
        :archive-sort="archiveSort"
        @update:page="onArchivePageChange"
        @update:sort="onArchiveSortChange"
      />

      <GroupAdminPanel
        v-else-if="activeTab === 'admin'"
        :group-id="group.id"
        :closed="group.closed"
      />
    </div>
  </AppLayout>
</template>
