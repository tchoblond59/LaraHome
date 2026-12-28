<script setup lang="ts">
import SensorWidget from './SensorWidget.vue'
import SwitchWidget from './SwitchWidget.vue'
import { Link } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { ArrowDown, ArrowUp, Settings2, Square, Trash2, Zap, Radio } from '@lucide/vue'
import { icons, type Change, type Widget } from '../dashboard'

const props = defineProps<{ item: Widget; editing: boolean; busy: boolean }>()
const emit = defineEmits<{ change: [change: Change]; remove: [] }>()
const level = ref(props.item.value ?? 0)
watch(() => [props.item.value, props.busy], () => { level.value = props.item.value ?? 0 })
const lit = computed(() => (props.item.value ?? 0) > 0)
const shutter = computed(() => props.item.value == null ? 'Inconnu' : level.value === 0 ? 'Ouvert' : level.value === 100 ? 'Fermé' : 'Fermé à ' + level.value + ' %')
const kinds = { light: 'Éclairage', shutter: 'Volet', counter: 'Compteur de cycles', relay: 'Relais', temperature: 'Température', motion: 'Présence', meter: 'Énergie du mois', unknown: 'Indisponible' }
const title = computed(() => props.item.component === 'shutter' ? props.item.name.replace(/^volet /i, '').replace(/^./, c => c.toUpperCase()) : props.item.name)
function can(action: string) {
  return !props.busy && props.item.actions?.some(command => command.id === action)
}
function toggle() {
  emit('change', { action: 'level', value: lit.value ? 0 : 100 })
}
</script>

<template>
  <article class="device" :data-tall="item.height > 1" :style="item.color ? { '--accent': item.color } : {}" :data-tinted="!!item.color" :class="{ sunny: item.component === 'dimmer' && lit }" :aria-busy="busy">
    <div class="flex items-start justify-between gap-2">
      <div class="flex min-w-0 items-center gap-2">
        <span v-if="item.icon" class="custom-icon"><component :is="icons[item.icon][0]" :size="21"/></span>
        <div class="min-w-0">
        <p class="text-xs font-semibold text-stone-600">{{ item.label ?? kinds[item.kind] }}</p>
        <h3 class="mt-1 text-lg leading-tight font-extrabold wrap-anywhere">{{ title }}</h3>
        </div>
      </div>
      <button v-if="editing" class="icon text-red-800" :aria-label="'Retirer ' + item.name" @click="emit('remove')"><Trash2 :size="18"/></button>
      <Link v-else-if="item.settings" :href="item.settings" class="icon" :aria-label="'Réglages de ' + item.name"><Settings2 :size="17"/></Link>
    </div>
    <SwitchWidget v-if="item.component === 'switch'" :item="item" :busy="busy || editing" @change="emit('change', $event)" />
    <div v-else-if="item.component === 'dimmer'" class="my-auto flex items-center justify-between gap-2 py-3">
      <div class="flex items-center gap-3">
        <svg viewBox="0 0 56 60" width="50" height="55" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" aria-hidden="true">
          <circle v-if="lit" cx="28" cy="27" r="26" fill="#ffdf81" stroke="none"/>
          <path d="M21 43C21 35 13 34 13 24a15 15 0 0 1 30 0c0 10-8 11-8 19Z" :fill="lit ? '#fffae5' : '#f3f5ef'"/>
          <path d="M22 48h12m-10 5h8M28 42V31l-5-5m5 5 5-5"/>
        </svg>
        <strong class="text-xl tabular-nums">{{ item.value == null ? '—' : !lit ? 'Éteint' : level + ' %' }}</strong>
      </div>
      <button class="switch" role="switch" :aria-checked="lit" :aria-label="item.name" :disabled="!can('level')" @click="toggle"><span/></button>
    </div>
    <div v-else-if="item.component === 'shutter'" class="my-auto flex items-center justify-between gap-2 py-3">
      <svg viewBox="0 0 72 56" width="68" height="54" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="7" y="4" width="58" height="46" rx="3" fill="#d9eee9"/>
        <circle cx="47" cy="22" r="7" fill="#f3c469" stroke="none"/>
        <path d="M10 40 27 25 40 38 51 31 63 42V49H10Z" fill="#86b9aa" stroke="none"/>
        <path d="M36 9V50M3 51H69"/>
        <rect x="7" y="4" width="58" :height="7+level*.38" rx="2" fill="#397169"/>
        <path v-for="n in Math.floor(level/13)" :key="n" :d="'M10 '+(7+n*5)+'h52'" stroke="#abcac0" stroke-width="1"/>
      </svg>
      <span class="text-sm font-bold">{{ shutter }}</span>
    </div>
    <div v-else-if="item.component === 'cycles'" class="mt-5 flex items-center gap-5">
      <svg viewBox="0 0 108 88" width="92" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
        <path d="M3 82H105M9 81V24L54 5 99 24V81" stroke-linejoin="round"/>
        <path d="M21 81V31H87V81" fill="#daeee6"/>
        <path v-for="n in 5" :key="n" :d="'M21 '+(23+n*9)+'H87'"/>
      </svg>
      <div><strong class="text-3xl">{{ item.value?.toLocaleString('fr-FR') ?? '—' }}</strong> cycles<p>{{ item.description }}</p></div>
    </div>
    <SensorWidget v-else-if="item.component === 'thermometer' || item.component === 'presence'" :item="item"/>
    <div v-else class="my-auto py-5">
      <component :is="item.component === 'energy' ? Zap : Radio" class="mb-2"/>
      <strong class="text-2xl">{{ item.value == null ? '—' : item.value.toLocaleString('fr-FR') + ' kWh' }}</strong>
      <p class="text-sm">{{ item.description }}</p>
    </div>
    <input v-if="item.component === 'dimmer' || item.component === 'shutter'" v-model.number="level" type="range" min="0" max="100" step="1" :aria-valuetext="level + ' %'" :disabled="!can(item.component === 'dimmer' ? 'level' : 'position')" class="w-full cursor-pointer accent-teal-900" :aria-label="(item.component === 'dimmer' ? 'Luminosité ' : 'Fermeture ') + item.name" @change="emit('change', { action: item.component === 'dimmer' ? 'level' : 'position', value: level })">
    <div v-if="item.component === 'shutter'" class="controls">
      <button v-for="(symbol, key) in { open: ArrowUp, stop: Square, close: ArrowDown }" :key="key" :disabled="!can(key)" :aria-label="({open:'Ouvrir',stop:'Stop',close:'Fermer'}[key]) + ' ' + item.name" @click="emit('change', { action: key })"><component :is="symbol" :size="key === 'stop' ? 14 : 18"/></button>
    </div>
    <label v-if="item.component === 'dimmer'" class="mt-3 flex items-center justify-between text-sm font-medium">Mode
      <select :value="item.mode || ''" :disabled="!can('mode')" class="rounded-lg bg-black/5 p-2" @change="emit('change', { action: 'mode', mode: ($event.target as HTMLSelectElement).value })">
        <option value="" disabled>Inconnu</option><option value="manual">Manuel</option><option value="auto">Auto</option><option value="time">Horaire</option>
      </select>
    </label>
  </article>
</template>

<style scoped>
.device { display:flex; flex-direction:column; padding:1.15rem; background:white; border:1px solid #163e3714; border-radius:1.35rem; box-shadow:0 3px 6px #163e3705; }
.sunny { background:linear-gradient(130deg,#fff1c7,#fff9eb); border-color:#eedca9 }
.icon { display:grid;place-items:center; min-width:36px; height:36px; border-radius:50%; background:#163e370a }
.device :deep(.switch) { background:#c7cfca; padding:4px; border-radius:99px; width:48px }
.device :deep(.switch span) { display:block; height:22px; width:22px; border-radius:50%; background:white }
.device :deep(.switch[aria-checked=true]) { background:#15564c }
.device :deep(.switch[aria-checked=true] span) { margin-left:auto }
.controls { display:flex; gap:5px; margin-top:.8rem }
.controls button { display:grid;place-items:center;flex:1;background:#eef3f0;padding:10px;border-radius:10px }
.controls button:hover, .icon:hover { background:#d3e6df }
.custom-icon { flex:none; padding:.55rem; color:white; border-radius:14px }
.device[data-tinted=true] { background:linear-gradient(130deg,color-mix(in srgb,var(--accent) 18%,white),white); border-color:color-mix(in srgb,var(--accent) 42%,#eee); box-shadow:inset 4px 0 var(--accent) }
.device[data-tinted=true] input { accent-color:color-mix(in srgb,var(--accent) 78%,black) }
.device[data-tinted=true] :deep(.switch[aria-checked=true]) { background:color-mix(in srgb,var(--accent) 78%,black) }
.custom-icon { background:color-mix(in srgb,var(--accent,#15564c) 64%,black) }
.device[data-tall=true] svg[aria-hidden=true]:not(.lucide) { width:clamp(90px,45%,190px);height:auto }
.device[data-tall=true] > div:nth-child(2) { flex-direction:column;justify-content:center;gap:1.25rem;margin-block:auto }
.device[data-tall=true] strong { font-size:1.65rem;line-height:1.25 }
</style>
