<script setup lang="ts">
import { computed, useId } from 'vue';
import LiveRulesFields from '@/Components/Live/LiveRulesFields.vue';
import {
  activeLiveRuleLabels,
  defaultLiveRules,
  type LiveRuleKey,
  type LiveRules,
} from '@/Components/Live/liveRules';

/** Die Regeln einer Online-Runde: zugeklappt steht da, was gilt, aufgeklappt folgen die Schalter. */
const rules = defineModel<LiveRules>({ required: true });
const open = defineModel<boolean>('open', { default: false });

const fieldsId = useId();

const isDefault = computed(() => {
  const defaults = defaultLiveRules();
  return (Object.keys(defaults) as LiveRuleKey[]).every(
    (key) => rules.value[key] === defaults[key],
  );
});

const summary = computed(() => activeLiveRuleLabels(rules.value).join(', ') || 'Alle Regeln aus');
</script>

<template>
  <section class="space-y-2">
    <button
      type="button"
      class="flex w-full cursor-pointer items-center gap-3 rounded-lg border border-default px-3 py-2.5 text-left transition hover:bg-elevated"
      :aria-expanded="open"
      :aria-controls="open ? fieldsId : undefined"
      @click="open = !open"
    >
      <span class="min-w-0 flex-1">
        <span class="block font-semibold text-highlighted">
          {{ isDefault ? 'Übliche Regeln' : 'Eigene Regeln' }}
        </span>
        <span class="block text-sm text-muted">{{ summary }}</span>
      </span>
      <span class="text-sm font-semibold text-secondary">{{ open ? 'Zuklappen' : 'Ändern' }}</span>
      <UIcon
        name="i-lucide-chevron-down"
        class="size-4.5 shrink-0 text-muted transition-transform"
        :class="{ 'rotate-180': open }"
      />
    </button>

    <div v-if="open" :id="fieldsId" class="space-y-2">
      <p class="text-sm text-muted">
        Gelten für die ganze Runde und lassen sich später nicht mehr ändern.
      </p>
      <LiveRulesFields v-model="rules" />
    </div>
  </section>
</template>
