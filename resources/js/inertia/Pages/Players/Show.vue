<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProfileBadgeCalendar from '@/Components/Players/ProfileBadgeCalendar.vue';
import ProfileCharts from '@/Components/Players/ProfileCharts.vue';
import ProfileStatisticsPanel from '@/Components/Players/ProfileStatisticsPanel.vue';
import ProfileTableStatistics from '@/Components/Players/ProfileTableStatistics.vue';
import RoundArchive from '@/Components/Rounds/RoundArchive.vue';
import ListSelect from '@/Components/Ui/ListSelect.vue';
import { useRoundArchiveVisit } from '@/composables/useRoundArchiveVisit';
import { useTabInUrlHash } from '@/composables/useTabInUrlHash';
import { show as showGroup } from '@/routes/groups';
import { show as showPlayer } from '@/routes/players';
import { edit as editUser } from '@/routes/users';
import type { PlayerShowProps } from '@/types/players-show';

const props = defineProps<PlayerShowProps>();

const page = usePage();
const isOwnProfile = computed(() => page.props.auth.player?.id === props.player.id);

const title = computed(() => `Profil von ${props.player.fullName}`);

const tabs = [
  { label: 'Statistiken', icon: 'i-lucide-user', value: 'statistiken' },
  { label: 'Am Tisch', icon: 'i-lucide-users', value: 'am-tisch' },
  { label: 'Graphen', icon: 'i-lucide-chart-area', value: 'graphen' },
  { label: 'Abzeichen', icon: 'i-lucide-award', value: 'abzeichen' },
  { label: 'Rundenarchiv', icon: 'i-lucide-history', value: 'rundenarchiv' },
  { label: 'Listen', icon: 'i-lucide-list', value: 'listen' },
];

const activeTab = useTabInUrlHash(tabs, 'statistiken', 'Players/Show');

const comparesWithList = ref(false);

function onGroupChange(groupId: number): void {
  router.visit(showPlayer.url({ player: props.player.id, group: groupId }), {
    preserveScroll: true,
    preserveState: true,
  });
}

const { onArchivePageChange, onArchiveSortChange } = useRoundArchiveVisit(
  () => props.archiveSort,
  (query) => showPlayer.url({ player: props.player.id, group: props.selectedGroupId }, { query }),
);
</script>

<template>
  <Head :title="title" />

  <AppLayout>
    <div class="mx-auto w-full max-w-5xl space-y-4">
      <header class="flex items-center gap-3.5 sm:gap-5">
        <UModal
          v-if="player.avatarPath && player.avatarFullPath"
          :title="player.fullName"
          :ui="{ content: 'max-w-2xl' }"
        >
          <button
            type="button"
            class="shrink-0 cursor-zoom-in rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            aria-label="Profilbild vergrößern"
          >
            <img
              :src="player.avatarPath"
              :alt="player.fullName"
              class="size-20 rounded-full object-cover sm:size-28"
            />
          </button>

          <template #body>
            <img :src="player.avatarFullPath" :alt="player.fullName" class="w-full rounded-md" />
          </template>
        </UModal>
        <img
          v-else-if="player.avatarPath"
          :src="player.avatarPath"
          :alt="player.fullName"
          class="size-20 shrink-0 rounded-full object-cover sm:size-28"
        />
        <UAvatar v-else :alt="player.fullName" class="size-20 shrink-0 text-2xl sm:size-28" />

        <div class="min-w-0 flex-1">
          <h1 class="text-xl font-bold text-pretty text-highlighted sm:text-2xl">
            {{ player.fullName }}
          </h1>
          <p class="text-sm text-muted">{{ profile.joinedLabel }}</p>
        </div>

        <!-- Am Handy nur das Icon, sonst bleibt dem Namen kein Platz. -->
        <UButton
          v-if="player.editableUserId !== null"
          :to="editUser.url(player.editableUserId)"
          color="neutral"
          variant="subtle"
          icon="i-lucide-user-cog"
          class="shrink-0 self-start max-sm:size-11 max-sm:justify-center"
          aria-label="Konto-Einstellungen"
        >
          <span class="max-sm:hidden">Konto-Einstellungen</span>
        </UButton>
      </header>

      <UTabs v-model="activeTab" :items="tabs" :content="false" class="w-full" />

      <ListSelect
        v-if="activeTab !== 'listen'"
        :selected-id="selectedGroupId"
        :options="groupOptions"
        :class="{ 'mx-auto max-w-2xl': activeTab === 'abzeichen' }"
        @change="onGroupChange"
      />

      <USwitch
        v-if="activeTab === 'statistiken' && listComparison"
        v-model="comparesWithList"
        label="Mit der Liste vergleichen"
      />

      <ProfileStatisticsPanel
        v-if="activeTab === 'statistiken'"
        :profile="profile"
        :played-games="playedGames"
        :list-comparison="comparesWithList ? listComparison : null"
        :first-name="player.firstName"
        :badges="badges"
        :badge-count="badgeCount"
      />

      <template v-else-if="activeTab === 'am-tisch'">
        <ProfileTableStatistics
          v-if="profile.statistics"
          :key="selectedGroupId"
          :statistics="tableStatistics"
          :first-name="player.firstName"
          :is-own-profile="isOwnProfile"
        />
        <p v-else class="text-lg text-toned">Statistiken werden ab dem 10. Spiel angezeigt.</p>
      </template>

      <template v-else-if="activeTab === 'graphen'">
        <ProfileCharts
          v-if="profile.statistics"
          :key="selectedGroupId"
          :chart-data="profileChart"
        />
        <p v-else class="text-lg text-toned">Statistiken werden ab dem 10. Spiel angezeigt.</p>
      </template>

      <template v-else-if="activeTab === 'abzeichen'">
        <ProfileBadgeCalendar v-if="badges.length > 0" :years="badges" />
        <p v-else class="text-lg text-toned">Bisher keine Abzeichen auf dieser Liste.</p>
      </template>

      <RoundArchive
        v-else-if="activeTab === 'rundenarchiv'"
        :rounds="rounds"
        :archive-sort="archiveSort"
        :highlight-own-rounds="!isOwnProfile"
        @update:page="onArchivePageChange"
        @update:sort="onArchiveSortChange"
      />

      <ul v-else class="space-y-2">
        <li v-for="group in groupOptions" :key="group.id">
          <Link
            :href="showGroup.url(group.id)"
            class="font-medium text-highlighted hover:underline"
          >
            {{ group.name }}
          </Link>
        </li>
      </ul>
    </div>
  </AppLayout>
</template>
