<script setup lang="ts">
import { useId } from 'vue';
import { EWIGE_LISTE } from '@/composables/useRoundListSelection';
import type { CreateRoundList } from '@/types/round-create';

defineProps<{
  lists: Pick<CreateRoundList, 'id' | 'name'>[];
  isSelected: (listId: number) => boolean;
  isLocked: (listId: number) => boolean;
}>();

const emit = defineEmits<{
  toggle: [listId: number, selected: boolean];
}>();

const idPrefix = useId();
</script>

<template>
  <section class="space-y-2">
    <h2 class="text-lg font-semibold text-highlighted">Zählt für</h2>

    <!-- Gesperrte Listen (Ewige Liste, geschlossene Listen) lassen sich nicht abwählen:
         Schloss statt Schalter. Abgewählte Listen treten grau zurück. -->
    <ul class="divide-y divide-default rounded-lg border border-default bg-default">
      <li
        v-for="list in lists"
        :key="list.id"
        class="flex min-h-11 items-center justify-between gap-3 px-3"
      >
        <span
          :id="`${idPrefix}-${list.id}`"
          class="truncate font-medium"
          :class="isSelected(list.id) ? 'text-highlighted' : 'text-muted'"
        >
          {{ list.name }}
        </span>
        <span
          v-if="isLocked(list.id)"
          class="flex shrink-0 items-center gap-1.5 text-sm text-muted"
        >
          {{ list.id === EWIGE_LISTE.id ? 'immer dabei' : 'geschlossen' }}
          <UIcon name="i-lucide-lock" class="size-4" />
        </span>
        <USwitch
          v-else
          :model-value="isSelected(list.id)"
          :aria-labelledby="`${idPrefix}-${list.id}`"
          color="primary"
          @update:model-value="(value: boolean) => emit('toggle', list.id, value)"
        />
      </li>
    </ul>
  </section>
</template>
