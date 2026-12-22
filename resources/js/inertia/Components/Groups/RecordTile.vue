<script setup lang="ts">
import { computed } from 'vue';
import { formatRecord } from '@/Components/Groups/recordFormat';
import RecordHolders from '@/Components/Groups/RecordHolders.vue';
import type { RecordRow } from '@/types/groups-show';

/** Label, Wert und wer den Rekord hält; bei mehreren nur Avatare und wie viele es noch sind. */
const props = defineProps<{
  label: string;
  record: RecordRow;
}>();

const MAX_AVATARS = 3;

const avatars = computed(() => props.record.holders.slice(0, MAX_AVATARS));
const hiddenCount = computed(() => props.record.holders.length - avatars.value.length);
const isShared = computed(() => props.record.holders.length > 1);
const names = computed(() => props.record.holders.map((holder) => holder.firstName).join(', '));
</script>

<template>
  <div class="min-w-0">
    <p class="text-xs text-toned">{{ label }}</p>
    <p class="mt-1 text-xl font-bold text-highlighted tabular-nums">{{ formatRecord(record) }}</p>
    <div
      class="mt-1.5 flex min-w-0 items-center gap-1.5 text-xs"
      :title="isShared ? names : undefined"
    >
      <span class="flex shrink-0 -space-x-1" aria-hidden="true">
        <UAvatar
          v-for="(holder, index) in avatars"
          :key="index"
          :src="holder.avatarPath ?? undefined"
          :alt="holder.firstName"
          size="2xs"
          class="bg-accented ring-2 ring-(--ui-bg-elevated)"
        />
      </span>
      <template v-if="isShared">
        <span class="sr-only">{{ names }}</span>
        <span v-if="hiddenCount > 0" class="text-muted" aria-hidden="true"
          >+ {{ hiddenCount }}</span
        >
      </template>
      <RecordHolders v-else :holders="record.holders" class="truncate" />
    </div>
  </div>
</template>
