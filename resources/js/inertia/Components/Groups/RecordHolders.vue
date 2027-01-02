<script setup lang="ts">
import ProfileLink from '@/Components/Ui/ProfileLink.vue';
import type { RecordHolder } from '@/types/groups-show';

defineProps<{
  holders: Array<Pick<RecordHolder, 'firstName' | 'path'>>;
}>();

function separator(index: number, count: number): string {
  if (index === count - 1) {
    return '';
  }
  return index === count - 2 ? ' und ' : ', ';
}
</script>

<template>
  <span class="text-muted">
    <template v-for="(holder, index) in holders" :key="index">
      <ProfileLink :href="holder.path" class="text-muted!">{{ holder.firstName }}</ProfileLink>{{
        separator(index, holders.length)
      }}
    </template>
  </span>
</template>
