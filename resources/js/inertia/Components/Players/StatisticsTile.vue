<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
  label: string;
  value: string;
  /** Macht den Wert zum Link. */
  href?: string;
  /** Jeder Eintrag steht in einer eigenen Zeile. */
  hints?: Array<string | null>;
}>();
</script>

<template>
  <div class="min-w-0 rounded-lg bg-elevated p-3 sm:p-4">
    <p class="text-xs text-muted sm:text-sm">{{ label }}</p>
    <p class="mt-1 text-2xl font-bold text-highlighted">
      <Link v-if="href" :href="href" class="hover:underline">{{ value }}</Link>
      <template v-else>{{ value }}</template>
    </p>
    <template v-for="(hint, index) in hints" :key="index">
      <p v-if="hint" class="mt-0.5 text-xs text-muted">{{ hint }}</p>
    </template>
    <slot />
  </div>
</template>
