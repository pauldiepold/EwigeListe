<script setup lang="ts">
import type { Component } from 'vue';
import { computed, h, ref, resolveComponent } from 'vue';
import type { Cell, ColumnDef, Row, SortingState } from '@tanstack/vue-table';
import { formatNumber } from '@/Components/Players/statisticsFormat';
import ProfileLink from '@/Components/Ui/ProfileLink.vue';
import { sortIcon, sortIconClass } from '@/composables/tableSorting';
import type { GroupMember } from '@/types/groups-show';

const props = defineProps<{
  members: GroupMember[];
  highlightPlayerId: number | null;
}>();

const sorting = ref<SortingState>([{ id: 'games', desc: true }]);

function sortableHeader(label: string): ColumnDef<GroupMember>['header'] {
  return ({ column }) =>
    h(resolveComponent('UButton') as Component, {
      color: 'neutral',
      variant: 'ghost',
      size: 'sm',
      class: ['-mx-2.5', column.getIsSorted() ? 'font-bold' : 'text-muted'],
      label,
      // Vor der Beschriftung, damit sie über den rechtsbündigen Zahlen steht.
      ...(column.id === 'name'
        ? { trailingIcon: sortIcon(column), ui: { trailingIcon: sortIconClass(column) } }
        : { icon: sortIcon(column), ui: { leadingIcon: sortIconClass(column) } }),
      onClick: column.getToggleSortingHandler(),
    });
}

/** Zahlen rechtsbündig, die sortierte Spalte tritt hervor. */
const numberColumnMeta = {
  class: {
    th: 'text-right',
    td: (cell: Cell<GroupMember, unknown>) =>
      cell.column.getIsSorted() ? 'text-right font-semibold text-highlighted' : 'text-right',
  },
};

function numberColumn(
  key: 'games' | 'points' | 'pointsPerGame' | 'soli',
  label: string,
  decimals = 0,
): ColumnDef<GroupMember> {
  return {
    id: key,
    accessorKey: key,
    header: sortableHeader(label),
    cell: ({ row }) => formatNumber(row.original[key], decimals),
    meta: numberColumnMeta,
  };
}

const columns: ColumnDef<GroupMember>[] = [
  { id: 'place', header: () => h('span', { class: 'sr-only' }, 'Platz') },
  { id: 'name', accessorKey: 'fullName', header: sortableHeader('Name') },
  numberColumn('games', 'Spiele'),
  numberColumn('points', 'Punkte'),
  numberColumn('pointsPerGame', 'Schnitt', 2),
  numberColumn('soli', 'Soli'),
];

/** Platz in der sortierten Spalte, der höchste Wert steht auf 1; nach Namen gibt es keine Plätze. */
const places = computed<Map<number, number>>(() => {
  const column = sorting.value[0]?.id;
  if (
    column !== 'games' &&
    column !== 'points' &&
    column !== 'pointsPerGame' &&
    column !== 'soli'
  ) {
    return new Map();
  }
  const values = props.members.map((member) => member[column]).sort((a, b) => b - a);
  return new Map(props.members.map((member) => [member.id, values.indexOf(member[column]) + 1]));
});

const tableMeta = computed(() => ({
  class: {
    tr: (row: Row<GroupMember>) =>
      row.original.id === props.highlightPlayerId ? 'bg-primary/15' : '',
  },
}));
</script>

<template>
  <!-- Am Handy bis an den Rand wie die Spieltabelle: hebt das Seiten-Padding auf. -->
  <div class="-mx-4 overflow-x-auto sm:mx-0">
    <UTable
      v-model:sorting="sorting"
      :data="members"
      :columns="columns"
      :meta="tableMeta"
      :get-row-id="(member: GroupMember) => String(member.id)"
      :ui="{
        th: 'px-1.5 py-2 first:w-0 first:pr-0 last:pr-2.5 sm:px-3',
        td: 'px-1.5 py-2 tabular-nums first:pr-0 first:text-right last:pr-2.5 sm:px-3',
      }"
      class="w-full"
    >
      <template #place-cell="{ row }">{{ places.get(row.original.id) }}</template>

      <template #name-cell="{ row }">
        <ProfileLink
          :href="row.original.path"
          :own="row.original.id === highlightPlayerId"
          class="flex items-center gap-2 font-medium"
        >
          <UAvatar
            :src="row.original.avatarPath ?? undefined"
            :alt="row.original.fullName"
            loading="lazy"
            size="sm"
          />
          <span class="whitespace-normal">{{ row.original.fullName }}</span>
        </ProfileLink>
      </template>
    </UTable>
  </div>
</template>
