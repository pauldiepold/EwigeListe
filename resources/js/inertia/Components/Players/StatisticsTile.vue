<script setup lang="ts">
defineProps<{
  label: string;
  value: string;
  /** Jeder Eintrag steht in einer eigenen Zeile. */
  hints?: Array<string | null>;
}>();
</script>

<template>
  <div class="min-w-0 rounded-lg bg-elevated p-3 sm:p-4">
    <p class="text-xs text-muted sm:text-sm">{{ label }}</p>
    <p class="mt-1 text-2xl font-bold text-highlighted">{{ value }}</p>
    <template v-for="(hint, index) in hints" :key="index">
      <p v-if="hint" class="mt-0.5 text-xs text-muted">{{ hint }}</p>
    </template>
    <slot />
  </div>
</template>
