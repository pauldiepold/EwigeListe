<script setup lang="ts">
import { computed } from 'vue';
import type { CreateRoundPlayer } from '@/types/round-create';

/** Übernimmt die letzte Runde als Vorlage; zeigt vorab, wer dabei war. */
const props = defineProps<{
  players: CreateRoundPlayer[];
}>();

defineEmits<{
  apply: [];
}>();

const names = computed(() => props.players.map((player) => player.firstName).join(', '));
</script>

<template>
  <button
    type="button"
    class="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-primary/40 bg-primary/10 px-3 py-2.5 text-left transition hover:bg-primary/15"
    @click="$emit('apply')"
  >
    <UIcon name="i-lucide-history" class="size-5 shrink-0 text-primary" />
    <span class="min-w-0 flex-1">
      <span class="block font-semibold text-highlighted">Gleiche Runde wie zuletzt</span>
      <span class="block text-sm text-toned">{{ names }}</span>
    </span>
    <UIcon name="i-lucide-chevron-right" class="size-4.5 shrink-0 text-muted" />
  </button>
</template>
