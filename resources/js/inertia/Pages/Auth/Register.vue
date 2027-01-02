<script setup lang="ts">
import { useTemplateRef } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TurnstileWidget from '@/Components/Auth/TurnstileWidget.vue';
import { login, register } from '@/routes';
import { socialite } from '@/routes/auth';
import type { RegisterProps } from '@/types/auth';

defineProps<RegisterProps>();

const captcha = useTemplateRef('captcha');

const form = useForm({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: '',
  'cf-turnstile-response': '',
});

function navigateToGoogle(): void {
  window.location.href = socialite.url('google');
}

function submit(): void {
  form.post(register.url(), {
    // Auch nach Server- und Netzwerkfehlern; nach der Registrierung ist das Widget schon weg.
    onFinish: () => {
      form.reset('password', 'password_confirmation');
      captcha.value?.reset();
    },
  });
}
</script>

<template>
  <Head title="Registrieren" />

  <AppLayout>
    <div class="mx-auto w-full max-w-md space-y-6 py-8">
      <UCard>
        <template #header>
          <h2 class="text-lg font-semibold">Registrieren</h2>
        </template>

        <div class="space-y-6">
          <UButton
            block
            color="neutral"
            variant="outline"
            icon="i-lucide-globe"
            label="Mit Google registrieren"
            @click="navigateToGoogle"
          />

          <USeparator label="Oder mit E-Mail registrieren" />

          <form class="space-y-4" @submit.prevent="submit">
            <UFormField label="Vorname" :error="form.errors.first_name" required>
              <UInput
                v-model="form.first_name"
                name="first_name"
                autocomplete="given-name"
                autofocus
                :disabled="form.processing"
              />
            </UFormField>

            <UFormField label="Nachname" :error="form.errors.last_name" required>
              <UInput
                v-model="form.last_name"
                name="last_name"
                autocomplete="family-name"
                :disabled="form.processing"
              />
            </UFormField>

            <UFormField label="E-Mail" :error="form.errors.email" required>
              <UInput
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="email"
                :disabled="form.processing"
              />
            </UFormField>

            <UFormField label="Passwort" :error="form.errors.password" required>
              <UInput
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="new-password"
                :disabled="form.processing"
              />
            </UFormField>

            <UFormField label="Passwort bestätigen" required>
              <UInput
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                :disabled="form.processing"
              />
            </UFormField>

            <UFormField :error="form.errors['cf-turnstile-response']">
              <TurnstileWidget
                ref="captcha"
                v-model:token="form['cf-turnstile-response']"
                :site-key="captchaSiteKey"
              />
            </UFormField>

            <UButton
              type="submit"
              color="primary"
              block
              icon="i-lucide-user-plus"
              label="Registrieren"
              :loading="form.processing"
            />
          </form>

          <p class="text-center text-sm text-muted">
            Bereits registriert?
            <ULink :to="login.url()" class="text-primary font-medium">Anmelden</ULink>
          </p>
        </div>
      </UCard>
    </div>
  </AppLayout>
</template>
