<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useSortable } from '@vueuse/integrations/useSortable';
import LiveRulesConfirmModal from '@/Components/Live/LiveRulesConfirmModal.vue';
import LiveRulesDisclosure from '@/Components/Live/LiveRulesDisclosure.vue';
import { defaultLiveRules } from '@/Components/Live/liveRules';
import LastRoundButton from '@/Components/Rounds/LastRoundButton.vue';
import QuickRegisterModal from '@/Components/Rounds/QuickRegisterModal.vue';
import RoundListSelection from '@/Components/Rounds/RoundListSelection.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useRoundListSelection } from '@/composables/useRoundListSelection';
import { store as storeRound } from '@/routes/rounds';
import type { CreateRoundPlayer, LastRound } from '@/types/round-create';

const MIN_PLAYERS = 4;
const MAX_PLAYERS = 7;

/** So lange hält man eine Zeile auf dem Touchscreen, bevor sie sich ziehen lässt; kürzer scrollt. */
const TOUCH_HOLD_DELAY_MS = 150;

const props = defineProps<{
  players: CreateRoundPlayer[];
  lastRound: LastRound | null;
}>();

const authPlayerId = usePage().props.auth.player?.id;

const searchTerm = ref('');
const selectedPlayers = ref<CreateRoundPlayer[]>([]);

const form = useForm({
  players: [] as number[],
  groups: [] as number[],
  liveGame: false,
});

/** Die Regeln liegen neben dem Formular und gehen nur bei einer Online-Runde als einzelne Felder mit. */
const liveRules = ref(defaultLiveRules());
const rulesOpen = ref(false);
const confirmingRules = ref(false);
const rulesSection = useTemplateRef<HTMLElement>('rulesSection');

const modes = [
  { label: 'Offline', hint: 'am Tisch', icon: 'i-lucide-users', value: 'offline' },
  { label: 'Online', hint: 'in der App', icon: 'i-lucide-smartphone', value: 'online' },
];

const mode = computed({
  get: () => (form.liveGame ? 'online' : 'offline'),
  set: (value: string) => {
    form.liveGame = value === 'online';
  },
});

const {
  selectableLists,
  selectedListIds,
  isSelected,
  isLocked,
  setSelected,
  selectOnly,
  reselectStandardListsOf,
} = useRoundListSelection(selectedPlayers);

const canAddPlayers = computed(() => selectedPlayers.value.length < MAX_PLAYERS);
const canStart = computed(() => selectedPlayers.value.length >= MIN_PLAYERS);

/** Färbt den Hinweis neben dem Button rot, sobald jemand mit zu wenigen Personen starten wollte. */
const hasTriedToStart = ref(false);

const statusHint = computed(() => {
  if (canStart.value) {
    const lists = selectedListIds.value.length;
    return `${selectedPlayers.value.length} Personen, ${lists} ${lists === 1 ? 'Liste' : 'Listen'}`;
  }
  const missing = MIN_PLAYERS - selectedPlayers.value.length;
  return missing === 1 ? 'Noch eine Person fehlt' : `Noch ${missing} Personen fehlen`;
});

/**
 * Validierungsfehler der Seite. Kein Feld des Formulars hat ein eigenes Eingabefeld
 * (Spieler und Listen werden per Auswahl gesetzt), daher ein Alert für den ersten Fehler.
 */
const validationError = computed(() => Object.values(form.errors)[0]);

const filteredPlayers = computed(() => {
  const query = searchTerm.value.trim().toLowerCase();
  return props.players.filter((player) => {
    const fullName = player.fullName.toLowerCase();
    const notSelected = !selectedPlayers.value.some((entry) => entry.id === player.id);
    return notSelected && fullName.includes(query);
  });
});

/** Wer schon in der Runde ist, fehlt in den Treffern, ist aber nicht unbekannt. */
const isSearchedPlayerSelected = computed(() => {
  const query = searchTerm.value.trim().toLowerCase();
  return selectedPlayers.value.some((player) => player.fullName.toLowerCase().includes(query));
});

/** Ein nicht gefundener Name; die Schnellregistrierung übernimmt ihn. */
const unknownName = computed(() =>
  filteredPlayers.value.length === 0 && !isSearchedPlayerSelected.value
    ? searchTerm.value.trim()
    : '',
);

const lastRoundPlayers = computed(() =>
  (props.lastRound?.playerIds ?? []).flatMap(
    (id) => props.players.find((player) => player.id === id) ?? [],
  ),
);

/** Einmal übernommen, hat die Vorlage ihren Zweck erfüllt und macht Platz. */
const hasAppliedLastRound = ref(false);

function applyLastRound(): void {
  selectedPlayers.value = [...lastRoundPlayers.value];
  selectOnly(props.lastRound?.listIds ?? []);
  searchTerm.value = '';
  hasAppliedLastRound.value = true;
}

function addPlayer(player: CreateRoundPlayer): void {
  if (!canAddPlayers.value || selectedPlayers.value.some((entry) => entry.id === player.id)) {
    return;
  }
  selectedPlayers.value.push(player);
  reselectStandardListsOf(player);
  searchTerm.value = '';
}

/** Spieler aus der Schnellregistrierung; `players` ist nach dem Redirect schon neu geladen. */
function addPlayerById(playerId: number): void {
  const player = props.players.find((entry) => entry.id === playerId);
  if (player) {
    addPlayer(player);
  }
}

function removePlayer(playerId: number): void {
  selectedPlayers.value = selectedPlayers.value.filter((player) => player.id !== playerId);
}

/**
 * Sitzreihenfolge per Ziehen, nur senkrecht: Statt einer frei schwebenden Kopie (ausgeblendet)
 * wandert die Zeile selbst durch die Liste. Am Griff startet das Ziehen sofort, an der übrigen
 * Zeile erst nach kurzem Halten, damit Wischen auf dem Handy weiter scrollt.
 */
const seatList = useTemplateRef<HTMLElement>('seatList');
const seatSortable = useSortable(seatList, selectedPlayers, {
  watchElement: true,
  animation: 150,
  direction: 'vertical',
  forceFallback: true,
  fallbackOnBody: true,
  fallbackClass: 'opacity-0!',
  ghostClass: 'bg-elevated',
  chosenClass: 'bg-elevated',
  delay: TOUCH_HOLD_DELAY_MS,
  delayOnTouchOnly: true,
  // Etwas Zittern beim Halten erlaubt; sonst wird am Handy fast jedes Halten zum Scrollen.
  touchStartThreshold: 5,
  filter: '[data-no-drag]',
  preventOnFilter: false,
});

/** Läuft vor Sortable (Capture-Phase), damit die Verzögerung schon für diesen Druck gilt. */
function chooseDragDelay(event: PointerEvent): void {
  const onHandle = (event.target as HTMLElement | null)?.closest('[data-drag-handle]');
  seatSortable.option('delay', onHandle ? 0 : TOUCH_HOLD_DELAY_MS);
}

/** Ohne Zeiger: Pfeiltasten am Griff. Der Fokus folgt dem Griff an seinen neuen Platz. */
async function movePlayer(fromIndex: number, toIndex: number): Promise<void> {
  if (toIndex < 0 || toIndex >= selectedPlayers.value.length) {
    return;
  }
  const next = [...selectedPlayers.value];
  const [moved] = next.splice(fromIndex, 1);
  next.splice(toIndex, 0, moved);
  selectedPlayers.value = next;

  await nextTick();
  seatList.value?.querySelector<HTMLElement>(`[data-drag-handle="${moved.id}"]`)?.focus();
}

/** Online-Runden fragen vorher nach den Regeln, weil sie sich danach nicht mehr ändern lassen. */
function submitRound(): void {
  hasTriedToStart.value = true;
  if (!canStart.value || form.processing) {
    return;
  }

  if (form.liveGame) {
    confirmingRules.value = true;
    return;
  }

  createRound();
}

/** „Regeln ändern“ in der Rückfrage: Die Schalter sind sonst zugeklappt. */
async function editRules(): Promise<void> {
  rulesOpen.value = true;
  await nextTick();
  rulesSection.value?.scrollIntoView?.({ block: 'start' });
}

function createRound(): void {
  form.players = selectedPlayers.value.map((player) => player.id);
  form.groups = selectedListIds.value;
  form
    .transform((data) => (data.liveGame ? { ...data, ...liveRules.value } : data))
    // Nur bei Fehlern bleiben, wo man ist; die neue Runde öffnet oben.
    .post(storeRound.url(), {
      preserveScroll: 'errors',
      onFinish: () => {
        confirmingRules.value = false;
      },
    });
}

const initialPlayer = props.players.find((player) => player.id === authPlayerId);
if (initialPlayer) {
  addPlayer(initialPlayer);
}
</script>

<template>
  <Head title="Neue Runde starten" />

  <AppLayout title="Neue Runde starten">
    <template #actionBar>
      <div class="mx-auto w-full max-w-md space-y-3">
        <UAlert
          v-if="validationError"
          color="error"
          variant="subtle"
          icon="i-lucide-circle-alert"
          :title="validationError"
        />
        <div class="flex items-center justify-between gap-3">
          <p
            class="text-sm"
            :class="hasTriedToStart && !canStart ? 'text-error' : 'text-toned'"
            :role="hasTriedToStart && !canStart ? 'alert' : undefined"
          >
            {{ statusHint }}
          </p>
          <UButton
            :loading="form.processing"
            size="xl"
            color="primary"
            type="button"
            icon="i-lucide-play"
            label="Runde starten"
            class="shrink-0"
            @click="submitRound"
          />
        </div>
      </div>
    </template>

    <div class="mx-auto w-full max-w-md space-y-6">
      <section class="space-y-3">
        <LastRoundButton
          v-if="lastRoundPlayers.length && !hasAppliedLastRound"
          :players="lastRoundPlayers"
          @apply="applyLastRound"
        />

        <!-- Ein Kasten: Suche oben, darunter die Spieler mit den meisten Spielen zuerst. Die
             angeschnittene fünfte Zeile zeigt, dass die Liste scrollt. -->
        <div
          v-if="canAddPlayers"
          class="overflow-hidden rounded-lg border border-default bg-default"
        >
          <UInput
            v-model="searchTerm"
            icon="i-lucide-search"
            placeholder="Name suchen"
            aria-label="Person suchen"
            variant="none"
            size="lg"
            class="w-full border-b border-default"
            @keyup.enter="filteredPlayers.length === 1 ? addPlayer(filteredPlayers[0]) : null"
          />

          <div class="max-h-45 overflow-y-auto py-1">
            <button
              v-for="player in filteredPlayers"
              :key="player.id"
              type="button"
              class="flex w-full cursor-pointer items-center gap-3 px-3 py-1.5 text-left transition hover:bg-elevated"
              @click="addPlayer(player)"
            >
              <UAvatar :src="player.avatarPath ?? undefined" :alt="player.fullName" size="sm" />
              <span class="truncate">{{ player.fullName }}</span>
            </button>
            <p v-if="filteredPlayers.length === 0" class="px-3 py-2 text-sm text-muted">
              {{
                isSearchedPlayerSelected
                  ? 'Ist schon in der Runde.'
                  : 'Niemand mit diesem Namen gefunden.'
              }}
            </p>
          </div>

          <QuickRegisterModal :name="unknownName" @registered="addPlayerById" />
        </div>
        <p v-else class="text-center text-sm text-muted">
          Maximal {{ MAX_PLAYERS }} Personen pro Runde.
        </p>
      </section>

      <section v-if="selectedPlayers.length" class="space-y-2">
        <div>
          <h2 class="text-lg font-semibold text-highlighted">Sitzreihenfolge</h2>
          <p v-if="selectedPlayers.length > 1" class="text-sm text-muted">Zum Ändern ziehen.</p>
        </div>

        <ul
          ref="seatList"
          class="divide-y divide-default rounded-lg border border-default bg-default"
          @pointerdown.capture="chooseDragDelay"
        >
          <li
            v-for="(player, index) in selectedPlayers"
            :key="player.id"
            class="flex min-h-12 cursor-grab items-center gap-2 pl-1 select-none active:cursor-grabbing"
          >
            <span
              :data-drag-handle="player.id"
              role="button"
              tabindex="0"
              :aria-label="`Platz von ${player.fullName} ändern, mit Pfeiltasten`"
              class="grid h-9 w-7 shrink-0 touch-none place-items-center rounded text-dimmed focus-visible:outline-2 focus-visible:outline-primary"
              @keydown.up.prevent="movePlayer(index, index - 1)"
              @keydown.down.prevent="movePlayer(index, index + 1)"
            >
              <UIcon name="i-lucide-grip-vertical" class="size-4" />
            </span>
            <span class="w-3 shrink-0 text-center text-sm font-semibold text-muted tabular-nums">
              {{ index + 1 }}
            </span>
            <UAvatar :src="player.avatarPath ?? undefined" :alt="player.fullName" size="sm" />
            <span class="min-w-0 flex-1 truncate font-medium text-highlighted">
              {{ player.fullName }}
            </span>
            <span
              v-if="index === 0 && selectedPlayers.length > 1"
              class="shrink-0 text-sm font-semibold text-primary last:pr-3"
            >
              gibt zuerst
            </span>
            <!-- Die eigene Person bleibt immer dabei. -->
            <UButton
              v-if="player.id !== authPlayerId"
              data-no-drag
              icon="i-lucide-x"
              size="xl"
              color="neutral"
              variant="ghost"
              :aria-label="`${player.fullName} entfernen`"
              class="size-11 shrink-0 justify-center"
              :ui="{ leadingIcon: 'size-4.5' }"
              @click="removePlayer(player.id)"
            />
          </li>
        </ul>
      </section>

      <RoundListSelection
        v-if="selectedPlayers.length"
        :lists="selectableLists"
        :is-selected="isSelected"
        :is-locked="isLocked"
        @toggle="setSelected"
      />

      <section class="space-y-3">
        <!-- Anders als bei Seiten-Tabs bleiben am Handy beide Beschriftungen stehen: Es ist eine Auswahl. -->
        <UTabs
          v-model="mode"
          :items="modes"
          :content="false"
          class="w-full"
          :ui="{
            trigger: 'max-sm:data-[state=active]:shrink',
            label:
              'max-sm:group-data-[state=inactive]:group-has-[[data-slot=leadingIcon]]:not-sr-only',
          }"
        >
          <template #default="{ item }">
            {{ item.label }}
            <span class="font-normal max-[22rem]:hidden">{{ item.hint }}</span>
          </template>
        </UTabs>

        <div v-if="form.liveGame" ref="rulesSection" class="scroll-mt-4">
          <LiveRulesDisclosure v-model="liveRules" v-model:open="rulesOpen" />
        </div>
      </section>

      <LiveRulesConfirmModal
        v-model:open="confirmingRules"
        :rules="liveRules"
        :loading="form.processing"
        @confirm="createRound"
        @edit="editRules"
      />
    </div>
  </AppLayout>
</template>
