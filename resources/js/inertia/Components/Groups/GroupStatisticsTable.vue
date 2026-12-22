<script setup lang="ts">
import { formatStatistic } from '@/Components/Groups/recordFormat';
import type { GroupStatRow } from '@/types/groups-show';

defineProps<{
  rows: GroupStatRow[];
}>();
</script>

<template>
  <table class="w-full max-w-3xl table-fixed border-collapse text-left text-sm">
    <tbody>
      <tr v-for="row in rows" :key="row.label" class="border-b border-default last:border-b-0">
        <th scope="row" class="w-[60%] py-2 pr-2 font-normal text-toned sm:w-[67%]">
          {{ row.label }}
        </th>
        <td class="py-2 font-semibold text-highlighted tabular-nums">
          {{ formatStatistic(row.value) }}
        </td>
      </tr>
    </tbody>
  </table>
</template>
