<script setup lang="ts">
import type { GroupOption } from '@/types/rounds-index';

/** Auswahl der Liste, nur so breit wie ihr Name. */
defineProps<{
  selectedId: number;
  options: GroupOption[];
}>();

const emit = defineEmits<{
  change: [groupId: number];
}>();
</script>

<template>
  <UFormField
    label="Liste"
    orientation="horizontal"
    :ui="{
      root: 'justify-start gap-2.5',
      label: 'font-normal text-muted',
      container: 'min-w-0',
    }"
  >
    <!-- Lange Namen sollen in der offenen Auswahl nicht an der Breite des Feldes abgeschnitten sein. -->
    <USelect
      :model-value="selectedId"
      :items="options"
      value-key="id"
      label-key="name"
      class="max-w-full"
      :ui="{ content: 'w-auto min-w-(--reka-select-trigger-width)' }"
      @update:model-value="emit('change', $event)"
    />
  </UFormField>
</template>
