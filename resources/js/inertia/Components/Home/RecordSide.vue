<script setup lang="ts">
import { formatRecord } from '@/Components/Groups/recordFormat';
import RecordHolders from '@/Components/Groups/RecordHolders.vue';
import type { RecordRow } from '@/types/groups-show';

/** Eine Seite eines Rekordpaars, der Avatar steht außen. */
defineProps<{
  record: RecordRow;
  alignRight?: boolean;
}>();
</script>

<template>
  <div class="flex items-center gap-2.5" :class="{ 'flex-row-reverse text-right': alignRight }">
    <UAvatar
      :src="record.holders[0]?.avatarPath ?? undefined"
      :alt="record.holders[0]?.firstName"
      class="shrink-0 bg-accented"
      aria-hidden="true"
    />
    <div class="min-w-0 leading-tight">
      <p class="font-bold whitespace-nowrap text-highlighted tabular-nums">
        {{ formatRecord(record) }}
      </p>
      <RecordHolders :holders="record.holders" class="block truncate text-xs" />
    </div>
  </div>
</template>
