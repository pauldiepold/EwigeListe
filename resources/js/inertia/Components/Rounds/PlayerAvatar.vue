<script setup lang="ts">
/** Profilbild in Runden, mit Krone für alle, die vorn liegen. */
defineProps<{
  avatarPath: string | null;
  firstName: string;
  isLeading: boolean;
  avatarClass?: unknown;
}>();
</script>

<template>
  <span class="relative inline-flex">
    <UIcon
      v-if="isLeading"
      name="i-lucide-crown"
      class="absolute -top-3 left-1/2 size-4 -translate-x-1/2 text-warning"
      aria-label="Vorn"
    />
    <UAvatar :src="avatarPath ?? undefined" :alt="firstName" :class="avatarClass" />
  </span>
</template>
