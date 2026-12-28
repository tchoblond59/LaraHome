<script setup lang="ts">
import { useDashboardRealtime } from '../useDashboardRealtime'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { ArrowLeft, Check, Pencil, Play, Plus, RotateCcw, Trash2 } from '@lucide/vue'
import SiteHeader from '../Components/SiteHeader.vue'
import WidgetGrid from '../Components/WidgetGrid.vue'
import DeviceCard from '../Components/DeviceCard.vue'
import type { Change, Effect, Layout, Named, Scene, Widget } from '../dashboard'

const props = defineProps<{
  accountId?: number; reverbKey?: string | null; board: Named; userName: string; csrf: string; preview: boolean
  widgets: Widget[]; scenes: Scene[]; sensors: Named[]; scenarios: Named[]
}>()
const editing = ref(false)
const filter = ref('all')
const message = ref('')
const busy = ref<string[]>([])
const overrides = ref<Record<number, Partial<Widget>>>({})
const add = useForm({ name: '', sensor: '' })
const scene = useForm({ scenario: '' })
const draft = ref<Layout[]>([])
const layout = useForm<{ widgets: Layout[] }>({ widgets: [] })
const dirty = ref(false)
const items = computed(() => {
  const sources = new Map(props.widgets.map(w => [w.id, w]))
  if (!editing.value) return props.widgets.map(w => ({ ...w, ...overrides.value[w.sensorId] }))
  const ordered = draft.value
  return ordered.map(row => {
    const w = sources.get(row.id)!
    return { ...w, ...overrides.value[w.sensorId], ...row }
  })
})
function begin() {
  filter.value = 'all'
  message.value = ''
  dirty.value = false
  editing.value = true
  layout.clearErrors()
  syncDraft()
}
function syncDraft() {
  const previous = new Map(draft.value.map(row => [row.id, row]))
  const current = new Map(props.widgets.map(({ id, width, height, icon, color }) => [id, { id, width, height, icon, color }]))
  draft.value = dirty.value
    ? [...draft.value.filter(row => current.has(row.id)), ...Array.from(current.values()).filter(row => !previous.has(row.id))]
    : Array.from(current.values())
}
watch(() => props.widgets, () => { if (editing.value) syncDraft() }, { flush: 'sync' })
function saveLayout() {
  if (!dirty.value || !draft.value.length) { editing.value = false; return }
  layout.widgets = draft.value
  layout.put('/dashboard/' + props.board.id + '/layout', {
    preserveScroll: true,
    onSuccess: () => {
      editing.value = false
      dirty.value = false
      message.value = 'Disposition enregistrée'
    },
    onError: () => { message.value = 'Échec de l’enregistrement. Vérifie la disposition.' },
  })
}
const groups = computed(() => [
  { id: 'all', label: 'Tout', count: items.value.length },
  ...Object.entries(Object.fromEntries(items.value.map(w => [w.plugin + ':' + w.kind, w.label ?? 'Autres'])))
    .map(([id, label]) => ({ id, label, count: items.value.filter(w => w.plugin + ':' + w.kind === id).length })).filter(g => g.count),
])
const visible = computed(() => filter.value === 'all' ? items.value : items.value.filter(w => w.plugin + ':' + w.kind === filter.value))
const available = computed(() => props.scenarios.filter(s => !props.scenes.some(row => row.scenarioId === s.id)))
watch(groups, list => { if (!list.some(g => g.id === filter.value)) filter.value = 'all' })
function reset() {
  overrides.value = {}
  message.value = ''
  router.reload({ only: ['widgets', 'scenes'] })
}
function simulate(effects: Effect[]) {
  if (!props.preview) return
  for (const { kind, sensor, ...patch } of effects) {
    for (const w of props.widgets) {
      if (w.kind === kind && (sensor === null || sensor === w.sensorId)) {
        const previous = overrides.value[w.sensorId]
        const state: Widget['state'] = { ...w.state, ...previous?.state, ...patch }
        if (w.stateKey && 'value' in patch) state[w.stateKey] = patch.value
        overrides.value[w.sensorId] = { ...previous, ...('value' in patch ? { value: patch.value } : {}), state }
      }
    }
  }
}
const { status, syncing, resume, wake, socketId } = useDashboardRealtime(props, editing, simulate)
async function send(path: string, change: Change | null, item?: Widget) {
  const key = item ? 'device' + item.sensorId : 'scene'
  if (busy.value.includes(key)) return
  busy.value.push(key)
  message.value = ''
  const controller = new AbortController()
  let timeout: ReturnType<typeof setTimeout> | undefined
  try {
    if (!await resume()) {
      message.value = 'Connexion indisponible. Commande non envoyée.'
      return
    }
    if (item && !props.widgets.some(w => w.id === item.id && w.sensorId === item.sensorId
      && w.actions?.some(action => action.id === change?.action))) {
      message.value = 'Action indisponible sur cet équipement.'
      return
    }
    timeout = setTimeout(() => controller.abort(), 15000)
    const response = await fetch('/dashboard/' + props.board.id + '/' + path, {
      signal: controller.signal, method: 'POST', headers: { 'X-Socket-ID': socketId(), 'X-CSRF-TOKEN': props.csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(change ?? {}),
    })
    if (response.status === 401 || response.status === 419) {
      message.value = 'Session à actualiser. Commande non envoyée.'
      wake()
      return
    }
    if (!response.ok) throw new Error()
    const result = await response.json()
    if (result.status === 'simulated') {
      simulate(result.effects)
      if (item && change) {
        message.value = item.name + ' · Commande simulée'
      } else {
        message.value = result.skipped ? 'Simulation partielle · Actions ignorées : ' + result.skipped : 'Scénario simulé'
      }
    } else {
      message.value = 'Commande envoyée · Actualise pour vérifier l’état.'
      router.reload({ only: ['widgets'] })
    }
  } catch {
    message.value = 'Commande non confirmée. Vérifie l’état avant de réessayer.'
    wake()
  } finally {
    clearTimeout(timeout)
    busy.value = busy.value.filter(k => k !== key)
  }
}
function remove(row: Named, kind: 'widget' | 'scenario') {
  if (!confirm('Retirer « ' + row.name + ' » du tableau ?')) return
  router.post('/dashboard/' + (kind === 'widget' ? 'deletewidget' : 'deleteScenario') + '/' + props.board.id, { [kind]: row.id }, { preserveScroll: true })
}
function addWidget() {
  add.post('/dashboard/addwidget/' + props.board.id, { preserveScroll: true, onSuccess: () => { add.reset(); filter.value = 'all' } })
}
</script>

<template>
  <Head :title="board.name + ' · LaraHome'" />
  <SiteHeader :user-name="userName" :csrf="csrf"/>
  <main class="mx-auto max-w-6xl px-5 pt-7 pb-20 sm:px-8">
    <Link href="/?list=1" class="inline-flex items-center gap-2 text-sm font-bold text-teal-800 hover:underline"><ArrowLeft :size="16"/>Mes tableaux de bord</Link>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-4xl font-extrabold tracking-tight wrap-anywhere">{{ board.name }}</h1>
        <p v-if="syncing || status" role="status" class="text-sm font-bold">{{ syncing ? 'Synchronisation…' : status }}</p>
        <p v-if="preview" class="mt-2 text-sm text-stone-600">Aperçu local · Commandes simulées, sans envoi aux appareils.</p>
      </div>
      <div v-if="!editing" class="flex gap-2">
        <button class="tool bg-white" :disabled="busy.length > 0" @click="reset"><RotateCcw :size="16"/>{{ preview ? 'Réinitialiser' : 'Actualiser' }}</button>
        <button class="tool bg-teal-900 text-white" :aria-pressed="editing" @click="begin"><Pencil :size="16"/>Modifier</button>
      </div>
    </div>
    <div v-if="editing" class="sticky top-2 z-20 mt-5 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-white p-3 shadow-md">
      <span class="px-1 text-sm font-bold">{{ dirty ? 'Disposition modifiée' : 'Disposition des widgets' }}</span>
      <div class="flex gap-2">
        <button v-if="dirty" class="tool bg-stone-100" :disabled="layout.processing" @click="editing = false; dirty = false">Annuler</button>
        <button class="tool bg-teal-900 text-white" :disabled="layout.processing || add.processing || scene.processing" @click="saveLayout"><Check :size="16"/>{{ layout.processing ? 'Enregistrement…' : dirty ? 'Enregistrer' : 'Terminer' }}</button>
      </div>
      <p v-if="layout.hasErrors" role="alert" class="w-full text-sm text-red-800">{{ Object.values(layout.errors)[0] }}</p>
    </div>
    <p v-if="editing && preview" class="mt-4 text-sm">Les ajouts et retraits sont immédiats. La disposition et le style sont enregistrés avec « Enregistrer ».</p>
    <details v-if="editing" class="mt-4 rounded-2xl bg-white p-4">
      <summary class="cursor-pointer font-bold">Ajouter un widget ou un scénario</summary>
      <section class="mt-5 grid gap-5 md:grid-cols-2">
      <form class="grid gap-3" @submit.prevent="addWidget">
        <h2 class="font-bold">Ajouter un widget</h2>
        <select v-model="add.sensor" aria-label="Équipement" required @change="add.name = sensors.find(s => s.id === Number(add.sensor))?.name ?? ''">
          <option value="" disabled>Choisir un équipement</option><option v-for="s in sensors" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <input v-model="add.name" required maxlength="191" aria-label="Nom du widget" placeholder="Nom du widget">
        <button class="tool bg-teal-900 text-white" :disabled="add.processing"><Plus :size="16"/>Ajouter le widget</button>
        <p role="alert">{{ add.errors.sensor || add.errors.name }}</p>
      </form>
      <form class="flex flex-col gap-3" @submit.prevent="scene.post('/dashboard/addScenario/' + board.id, { preserveScroll: true, onSuccess: () => { scene.reset() } })">
        <h2 class="font-bold">Ajouter un scénario</h2>
        <template v-if="available.length">
          <select v-model="scene.scenario" aria-label="Scénario" required><option value="" disabled>Choisir un scénario</option><option v-for="s in available" :key="s.id" :value="s.id">{{ s.name }}</option></select>
          <button class="tool bg-teal-900 text-white" :disabled="scene.processing"><Plus :size="16"/>Ajouter le scénario</button>
        </template>
        <p v-else>Aucun autre scénario disponible.</p>
        <p role="alert">{{ scene.errors.scenario }}</p>
      </form>
    </section>
    </details>
    <section v-if="scenes.length" class="mt-7 rounded-3xl bg-[#163e37] p-5 text-white sm:p-6">
      <h2 class="mb-4 text-lg font-bold">Scénarios</h2>
      <div class="scenes grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
        <button v-for="s in scenes" :key="s.id" class="tool bg-white/10 hover:bg-white/20" :disabled="!editing && (!s.enabled || busy.length > 0)" @click="editing ? remove(s, 'scenario') : send('scenario/' + s.id + '/play', null)">
          <Trash2 v-if="editing" :size="16"/><Play v-else :size="15" class="fill-lime-200 text-lime-200"/>{{ s.name }}
        </button>
      </div>
    </section>
    <p v-if="editing" class="my-5 text-sm">Déplace les cartes par la poignée du haut. Tire le coin inférieur droit pour les redimensionner. La palette ouvre les options de style et de taille.</p>
    <div v-else class="my-6 flex flex-wrap gap-2" aria-label="Filtrer les widgets" role="group">
      <button v-for="g in groups" :key="g.id" class="tool" :class="filter === g.id ? 'bg-teal-900 text-white' : 'bg-white'" :aria-pressed="filter === g.id" @click="filter = g.id">{{ g.label }} <span class="opacity-75">{{ g.count }}</span></button>
    </div>
    <WidgetGrid v-slot="{ widget: w }" :items="visible" :editing="editing" :inert="layout.processing" @apply="draft = $event; dirty = true">
      <DeviceCard :preview="preview" :key="w.id" :item="w" :editing="editing" :busy="editing || busy.includes('device' + w.sensorId) || busy.includes('scene')" @change="send('widget/' + w.id + '/action', $event, w)" @remove="remove(w, 'widget')"/>
    </WidgetGrid>
    <p v-if="!items.length">Utilise « Modifier » pour ajouter ton premier widget.</p>
    <div role="status" class="fixed inset-x-4 bottom-5 mx-auto w-fit max-w-[90vw]">
      <button v-if="message" class="tool bg-teal-950 text-white shadow-xl" @click="message = ''">{{ message }} ×</button>
    </div>
  </main>
</template>

<style scoped>
.tool { display:inline-flex; align-items:center; justify-content:center; gap:.55rem; padding:.7rem 1rem; border-radius:99px; font-size:.875rem; font-weight:700 }
.tool:hover { box-shadow:0 0 0 2px #79a396 }
button:disabled { opacity:.55 }
@media (width < 40rem) {
  .scenes .tool { font-size:.8rem; padding:.65rem .35rem; gap:.3rem; overflow-wrap:anywhere }
  .scenes .tool:last-child:nth-child(odd) { grid-column:1/-1 }
}
form input, form select { padding:.65rem; border-radius:.65rem; border:1px solid #b0bfb7; min-width:0; width:100% }
</style>
