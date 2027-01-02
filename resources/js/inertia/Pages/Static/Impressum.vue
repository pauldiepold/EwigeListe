<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StaticArticle from '@/Components/Static/StaticArticle.vue';
</script>

<template>
  <Head title="Impressum" />

  <AppLayout title="Impressum">
    <StaticArticle>
      <h3>Angaben gemäß § 5 DDG</h3>
      <p>
        Paul Diepold<br />
        Wexstr. 28<br />
        10715 Berlin
      </p>

      <h3>Kontakt</h3>
      <p>
        Telefon: 01522-6573779<br />
        E-Mail:
        <a href="mailto:webmaster@ewige-liste.de">webmaster@ewige-liste.de</a>
      </p>
    </StaticArticle>
  </AppLayout>
</template>
