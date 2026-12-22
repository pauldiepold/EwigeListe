<script setup lang="ts">
import { login, register } from '@/routes';
</script>

<template>
  <section>
    <h1 class="mb-3 text-xl font-semibold text-highlighted">Die Ewige Doppelkopf-Liste</h1>
    <div class="flex gap-2">
      <UButton :to="login.url()" icon="i-lucide-log-in" label="Login" />
      <UButton :to="register.url()" color="neutral" variant="outline" label="Registrieren" />
    </div>
  </section>
</template>
