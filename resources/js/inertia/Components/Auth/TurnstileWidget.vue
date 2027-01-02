<script lang="ts">
/**
 * Lädt die Turnstile-API einmal pro App. Erst der `onload`-Callback der API garantiert, dass
 * `turnstile.render` bereit ist. Das Promise liegt auf Modulebene, damit es SPA-Navigation
 * überlebt: Kommt man auf die Seite zurück, während das Script noch lädt, wartet die neue
 * Instanz auf dasselbe Promise.
 */
let turnstileLoaded: Promise<void> | null = null;

function loadTurnstile(): Promise<void> {
  turnstileLoaded ??= new Promise((resolve, reject) => {
    window.onTurnstileLoad = () => resolve();
    const script = document.createElement('script');
    script.src =
      'https://challenges.cloudflare.com/turnstile/v0/api.js?onload=onTurnstileLoad&render=explicit';
    script.async = true;
    // Ladefehler (Netz, Adblocker): beim nächsten Besuch der Seite neu versuchen.
    const fail = () => {
      script.remove();
      turnstileLoaded = null;
      reject(new Error('Turnstile konnte nicht geladen werden.'));
    };
    script.onerror = fail;
    // Manche Blocker liefern statt eines Fehlers ein leeres Script.
    script.onload = () => {
      if (!window.turnstile) {
        fail();
      }
    };
    document.head.appendChild(script);
  });
  return turnstileLoaded;
}
</script>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { resolveColorMode } from '@/composables/inertiaColorMode';

const props = defineProps<{ siteKey: string }>();

/** Das Token für den Server, leer solange die Prüfung nicht bestanden ist. */
const token = defineModel<string>('token', { default: '' });

const container = ref<HTMLDivElement | null>(null);
const failed = ref(false);
let widgetId: string | null = null;

function showFailure(): void {
  token.value = '';
  failed.value = true;
}

function renderWidget(): void {
  // Die Seite kann verlassen worden sein, während das Script noch lud.
  if (!container.value || !window.turnstile) {
    return;
  }
  widgetId = window.turnstile.render(container.value, {
    sitekey: props.siteKey,
    language: 'de',
    theme: resolveColorMode(),
    size: 'flexible',
    'response-field': false,
    callback: (newToken) => {
      failed.value = false;
      token.value = newToken;
    },
    'expired-callback': () => {
      token.value = '';
    },
    // Turnstile versucht es danach selbst noch einmal; gelingt das, räumt `callback` auf.
    'error-callback': showFailure,
    'unsupported-callback': showFailure,
  });
}

/** Ein Token gilt nur einmal: nach jedem gescheiterten Absenden ein neues holen. */
function reset(): void {
  token.value = '';
  if (widgetId !== null) {
    window.turnstile?.reset(widgetId);
  }
}

defineExpose({ reset });

onMounted(() => {
  loadTurnstile().then(renderWidget).catch(showFailure);
});

onBeforeUnmount(() => {
  if (widgetId !== null) {
    window.turnstile?.remove(widgetId);
  }
});
</script>

<template>
  <div class="space-y-2">
    <div ref="container" />
    <UAlert
      v-if="failed"
      color="error"
      variant="subtle"
      icon="i-lucide-circle-alert"
      title="Die Sicherheitsprüfung konnte nicht geladen werden."
      description="Prüfe deinen Adblocker und lade die Seite neu."
    />
  </div>
</template>
