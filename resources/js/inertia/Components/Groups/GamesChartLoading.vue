<script setup lang="ts">
import AppLoadingIndicator from '@/Components/Ui/AppLoadingIndicator.vue';

defineProps<{
  /** Ohne eigenen Rahmen und niedriger, für den Einsatz in einer Karte. */
  embedded?: boolean;
}>();
</script>

<template>
  <div
    :class="{ 'mx-auto max-w-3xl rounded border border-default bg-elevated p-4': !embedded }"
    aria-busy="true"
  >
    <div
      class="flex flex-col items-center justify-center gap-2 rounded bg-muted/10"
      :class="embedded ? 'min-h-48' : 'min-h-[360px]'"
    >
      <AppLoadingIndicator label="Chart wird geladen…" size="md" />
    </div>
  </div>
</template>
