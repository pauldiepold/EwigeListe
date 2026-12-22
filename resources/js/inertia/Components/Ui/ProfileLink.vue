<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Ohne `href` darf der Betrachter das Profil nicht sehen: Es bleibt beim reinen Inhalt. */
defineProps<{
  href: string | null;
  /** Das eigene Profil trägt als einziger Name Orange. */
  own?: boolean;
}>();
</script>

<template>
  <component
    :is="href ? Link : 'span'"
    :href="href ?? undefined"
    :class="[
      own ? 'text-primary-600 dark:text-primary-400' : 'text-highlighted',
      { 'hover:underline': href },
    ]"
    ><slot
  /></component>
</template>
