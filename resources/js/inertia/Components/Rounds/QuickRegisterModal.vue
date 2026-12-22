<script setup lang="ts">
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { store as storeQuickRegister } from '@/routes/register/quick';

/**
 * Schnellregistrierung direkt in „Neue Runde“. Als Modal statt eigener Seite, damit die
 * bisherige Auswahl erhalten bleibt (`preserveState`); der neue Spieler kommt per Flash
 * `addedPlayerId` zurück und wird per `registered` an die Page gemeldet.
 * Der Auslöser ist die letzte Zeile des Suchkastens, bündig mit den Personen darüber.
 */
const props = withDefaults(
  defineProps<{
    /** Gesuchter, nicht gefundener Name; füllt das Formular vor. */
    name?: string;
  }>(),
  { name: '' },
);

const emit = defineEmits<{
  registered: [playerId: number];
}>();

const open = ref(false);

const form = useForm({
  first_name: '',
  last_name: '',
});

/** Das erste Wort ist der Vorname, der Rest der Nachname. */
watch(open, (isOpen) => {
  if (!isOpen) {
    return;
  }
  const [firstName = '', ...lastNames] = props.name.trim().split(/\s+/);
  form.first_name = firstName;
  form.last_name = lastNames.join(' ');
  form.clearErrors();
});

function submit(): void {
  form.post(storeQuickRegister.url(), {
    preserveState: true,
    preserveScroll: true,
    onSuccess: (page) => {
      const playerId = page.flash.addedPlayerId;
      form.reset();
      open.value = false;
      if (playerId !== undefined) {
        emit('registered', playerId);
      }
    },
  });
}

function close(): void {
  open.value = false;
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Neue Person registrieren"
    description="Legt eine neue Person an und fügt sie dieser Runde hinzu."
    :ui="{ content: 'top-4 translate-y-0 sm:top-16' }"
  >
    <button
      type="button"
      class="flex min-h-11 w-full cursor-pointer items-center gap-3 border-t border-default px-3 text-left font-medium text-secondary transition hover:bg-elevated"
    >
      <span class="grid w-7 shrink-0 place-items-center">
        <UIcon name="i-lucide-user-plus" class="size-5" />
      </span>
      <span class="truncate">
        {{ name ? `„${name}“ neu registrieren` : 'Neue Person registrieren' }}
      </span>
    </button>

    <template #body>
      <form id="quick-register-form" class="space-y-4" @submit.prevent="submit">
        <UFormField label="Vorname" :error="form.errors.first_name" required>
          <UInput
            v-model="form.first_name"
            name="first_name"
            autocomplete="off"
            :autofocus="!form.first_name"
            class="w-full"
            :disabled="form.processing"
          />
        </UFormField>

        <UFormField label="Nachname" :error="form.errors.last_name" required>
          <UInput
            v-model="form.last_name"
            name="last_name"
            autocomplete="off"
            :autofocus="!!form.first_name"
            class="w-full"
            :disabled="form.processing"
          />
        </UFormField>
      </form>
    </template>

    <template #footer>
      <div class="flex w-full justify-end gap-3">
        <UButton color="neutral" variant="outline" label="Abbrechen" @click="close" />
        <UButton
          type="submit"
          form="quick-register-form"
          color="primary"
          icon="i-lucide-user-plus"
          label="Registrieren"
          :loading="form.processing"
        />
      </div>
    </template>
  </UModal>
</template>
