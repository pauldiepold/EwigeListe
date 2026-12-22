<script setup lang="ts">
import { useId } from 'vue';

defineProps<{
  title: string;
}>();

const headingId = useId();
</script>

<template>
  <section
    :aria-labelledby="headingId"
    class="min-w-0 space-y-4 rounded-lg bg-default p-4 ring ring-default sm:p-5"
  >
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
      <h2 :id="headingId" class="text-lg font-semibold text-highlighted">{{ title }}</h2>
      <slot name="aside" />
    </div>
    <slot />
  </section>
</template>
