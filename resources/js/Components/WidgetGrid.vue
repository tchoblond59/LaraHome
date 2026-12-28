<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, shallowRef } from 'vue'
import { ArrowLeft, ArrowRight, Check, GripVertical, MoveDiagonal2, Palette, X } from '@lucide/vue'
import { icons, type Layout, type Widget } from '../dashboard'

const props = defineProps<{ items: Widget[]; editing: boolean }>()
const emit = defineEmits<{ apply: [rows: Layout[]] }>()
const grid = ref<HTMLElement>()
const dialog = ref<HTMLDialogElement>()
const selected = ref<Layout>()
const name = ref('')
const colors = { Sapin: '#0f766e', Prairie: '#549435', Ambre: '#e3a008', Corail: '#e56c34', Rose: '#db4968', Violet: '#9151be', Indigo: '#486ad9', Océan: '#1685b8' }
const rows = () => props.items.map(({ id, width, height, icon, color }) => ({ id, width, height, icon, color }))
const clamp = (n: number, max: number) => Math.min(max, Math.max(1, n))
const announcement = ref('')
function edit(w: Widget) {
  name.value = w.name
  selected.value = rows().find(x => x.id === w.id)
  dialog.value?.showModal()
}
function apply() {
  emit('apply', rows().map(w => w.id === selected.value?.id ? { ...selected.value } : w))
  dialog.value?.close()
}
function move(from: number, to: number) {
  if (from === to || to < 0 || to >= props.items.length) return
  const list = rows()
  list.splice(to, 0, ...list.splice(from, 1))
  announcement.value = props.items[from].name + ' · Position ' + (to + 1)
  emit('apply', list)
}
function keyboard(e: KeyboardEvent, index: number, resize: boolean) {
  if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(e.key)) return
  e.preventDefault()
  const delta = ['ArrowLeft', 'ArrowUp'].includes(e.key) ? -1 : 1
  if (resize) {
    const list = rows()
    const field = ['ArrowLeft', 'ArrowRight'].includes(e.key) ? 'width' : 'height'
    list[index][field] = clamp(list[index][field] + delta, field === 'width' ? 4 : 3)
    emit('apply', list)
    announcement.value = list[index].width + ' × ' + list[index].height
  } else move(index, index + delta)
  nextTick(() => (e.target as HTMLElement).focus())
}

type Drag = {
  pointer: number; index: number; resize: boolean; handle: HTMLElement
  x: number; y: number; startX: number; startY: number; scroll: number
  width: number; height: number; target: number; dx: number; dy: number
}
const drag = shallowRef<Drag>()
const active = computed(() => drag.value && Math.hypot(drag.value.dx, drag.value.dy) > 4)
let frame = 0
function start(e: PointerEvent, index: number, resize: boolean) {
  if (!e.isPrimary || e.button !== 0 || drag.value) return
  const handle = e.currentTarget as HTMLElement
  handle.setPointerCapture(e.pointerId)
  const { width, height } = props.items[index]
  drag.value = { pointer: e.pointerId, handle, index, resize, x: e.clientX, y: e.clientY,
    startX: e.clientX, startY: e.clientY, scroll: window.scrollY, width, height, target: index, dx: 0, dy: 0 }
  window.addEventListener('keydown', escape)
  window.addEventListener('blur', cancel)
  frame = requestAnimationFrame(tick)
}
function tick() {
  const d = drag.value
  if (!d) return
  if (active.value) {
    const speed = d.y < 75 ? -12 : d.y > innerHeight - 55 ? 12 : 0
    if (speed) {
      window.scrollBy(0, speed)
      track(d.x, d.y)
    }
  }
  frame = requestAnimationFrame(tick)
}
function track(x: number, y: number) {
  const d = drag.value
  const el = grid.value
  if (!d || !el) return
  const dx = x - d.startX
  const dy = y - d.startY + window.scrollY - d.scroll
  const w = props.items[d.index]
  const columns = getComputedStyle(el).gridTemplateColumns.split(' ').length
  const step = (el.clientWidth + 16) / columns
  const next = { ...d, x, y, dx, dy }
  if (d.resize) {
    next.width = columns === 1 ? w.width : clamp(Math.min(w.width, columns) + Math.round(dx / step), columns)
    next.height = clamp(w.height + Math.round(dy / ((el.children[d.index].clientHeight + 16) / w.height)), 3)
  } else {
    let best = Infinity
    Array.from(el.children).forEach((child, index) => {
      const r = child.getBoundingClientRect()
      const distance = Math.hypot(Math.max(0, r.left - x, x - r.right), Math.max(0, r.top - y, y - r.bottom))
      if (distance < best) { best = distance; next.target = index }
    })
  }
  drag.value = next
}
function pointer(e: PointerEvent) {
  if (e.pointerId === drag.value?.pointer) track(e.clientX, e.clientY)
}
function finish(e: PointerEvent) {
  if (e.pointerId !== drag.value?.pointer) return
  pointer(e)
  const d = drag.value
  if (active.value && d) {
    if (d.resize) {
      const list = rows()
      Object.assign(list[d.index], { width: d.width, height: d.height })
      emit('apply', list)
    } else move(d.index, d.target)
  }
  cancel()
}
function escape(e: KeyboardEvent) { if (e.key === 'Escape') cancel() }
function cancel() {
  const d = drag.value
  drag.value = undefined
  if (d?.handle.hasPointerCapture(d.pointer)) d.handle.releasePointerCapture(d.pointer)
  cancelAnimationFrame(frame)
  window.removeEventListener('keydown', escape)
  window.removeEventListener('blur', cancel)
}
onBeforeUnmount(cancel)
</script>

<template>
  <div ref="grid" class="widget-grid" :class="{ editing }">
    <div v-for="(w, i) in items" :key="w.id" class="cell" :data-widget="w.id"
      :class="{ target: active && !drag?.resize && drag?.target === i }"
      :style="{ '--width': w.width, '--height': w.height }">
      <div class="tile" :class="{ lifted: active && drag?.index === i && !drag.resize }"
        :style="active && drag?.index === i && !drag.resize ? { transform: 'translate(' + drag.dx + 'px,' + drag.dy + 'px)' } : {}">
        <div v-if="editing" class="tools" @pointermove="pointer" @pointerup="finish" @pointercancel="cancel" @lostpointercapture="cancel">
          <button class="handle" :aria-label="'Déplacer ' + w.name" title="Déplacer avec la poignée ou les flèches" @pointerdown="start($event, i, false)" @keydown="keyboard($event, i, false)"><GripVertical :size="19"/></button>
          <button :disabled="i === 0" :aria-label="'Reculer ' + w.name" @click="move(i, i-1)"><ArrowLeft :size="16"/></button>
          <button :disabled="i === items.length-1" :aria-label="'Avancer ' + w.name" @click="move(i, i+1)"><ArrowRight :size="16"/></button>
          <button class="ml-auto gap-1" :aria-label="'Personnaliser ' + w.name" @click="edit(w)"><Palette :size="17"/>{{ w.width }} × {{ w.height }}</button>
        </div>
        <slot :widget="w"/>
        <button v-if="editing" class="handle resize-grip" :aria-label="'Redimensionner ' + w.name" title="Redimensionner avec la poignée ou les flèches"
          @pointerdown="start($event, i, true)" @pointermove="pointer" @pointerup="finish" @pointercancel="cancel" @lostpointercapture="cancel" @keydown="keyboard($event, i, true)">
          <MoveDiagonal2 :size="18"/>
        </button>
      </div>
      <div v-if="active && drag?.resize && drag.index === i" class="outline-size"
        :style="{ gridColumn: 'auto', width: 'calc((100% + 16px) * ' + drag.width + ' / min(var(--cols), var(--width)) - 16px)', height: 'calc((100% + 16px) * ' + drag.height / w.height + ' - 16px)' }">
        <strong>{{ drag.width }} × {{ drag.height }}</strong>
      </div>
    </div>
  </div>
  <span class="sr-only" aria-live="polite">{{ announcement }}</span>
  <dialog ref="dialog" aria-labelledby="style-name" class="m-auto w-[min(92vw,26rem)] rounded-3xl p-6 text-teal-950 backdrop:bg-teal-950/40">
    <form v-if="selected" class="grid gap-5" @submit.prevent="apply">
      <div class="flex items-center justify-between gap-2"><h2 id="style-name" class="text-xl font-bold wrap-anywhere">{{ name }}</h2><button type="button" aria-label="Fermer" @click="dialog?.close()"><X/></button></div>
      <div class="flex gap-4">
        <label class="flex-1">Largeur<select v-model.number="selected.width"><option v-for="n in 4" :key="n" :value="n">{{ n }} colonne{{ n > 1 ? 's' : '' }}</option></select></label>
        <label class="flex-1">Hauteur<select v-model.number="selected.height"><option v-for="n in 3" :key="n" :value="n">{{ n }} ligne{{ n > 1 ? 's' : '' }}</option></select></label>
      </div>
      <fieldset><legend>Icône</legend>
        <div class="grid grid-cols-6 gap-1">
          <button v-for="([symbol, label], key) in icons" :key="key" class="choice" type="button" :aria-label="label" :title="label" :aria-pressed="selected.icon === key" @click="selected.icon = selected.icon === key ? null : key"><component :is="symbol" :size="20"/></button>
        </div>
      </fieldset>
      <fieldset><legend>Couleur</legend>
        <div class="flex flex-wrap items-center gap-2">
          <button v-for="(c, label) in colors" :key="c" type="button" class="swatch" :style="{ background: c }" :aria-pressed="selected.color === c" :aria-label="'Couleur ' + label" :title="label" @click="selected.color = selected.color === c ? null : c"><Check v-if="selected.color === c" :size="16"/></button>
          <input type="color" aria-label="Couleur personnalisée" :value="selected.color || '#0f766e'" @input="selected.color = ($event.target as HTMLInputElement).value">
        </div>
      </fieldset>
      <div class="flex items-center justify-between gap-2 text-sm font-bold">
        <button type="button" @click="selected.icon = null; selected.color = null">Style par défaut</button>
        <button class="rounded-full bg-teal-900 px-5 py-3 text-white">Appliquer</button>
      </div>
    </form>
  </dialog>
</template>

<style scoped>
.widget-grid { --cols:1; display:grid; grid-template-columns:repeat(var(--cols),minmax(0,1fr)); grid-auto-rows:minmax(244px,auto); gap:16px }
@media(min-width:640px){.widget-grid{--cols:2}}
@media(min-width:1024px){.widget-grid{--cols:3}}
@media(min-width:1280px){.widget-grid{--cols:4}}
.cell { position:relative; min-width:0; grid-column:span min(var(--width),var(--cols)); grid-row:span var(--height); display:flex }
.tile { display:flex; flex-direction:column; width:100%; min-width:0; position:relative }
.tile :deep(.device) { flex:1; min-width:0 }
.editing .tile { background:#e2ebe6; padding:0 3px 3px; border-radius:1.45rem }
.editing :deep(.device) { padding-bottom:2.9rem }
.tools { display:flex;align-items:center;padding:3px 5px;font-weight:700;font-size:.8rem }
.tools button,.resize-grip,.choice,.swatch { display:flex;align-items:center;justify-content:center;min-height:36px;min-width:36px;border-radius:12px;padding:5px }
.tools button:disabled { opacity:.3 }
.tools button:hover,.choice:hover { background:#ffffffaa }
.handle { touch-action:none;cursor:grab;user-select:none }
.resize-grip { position:absolute;bottom:7px;right:9px;cursor:nwse-resize;background:#e2ebe6 }
.lifted { z-index:12;opacity:.85;pointer-events:none;box-shadow:0 12px 30px #163e3733 }
.target,.outline-size { outline:3px dashed #0d7669;outline-offset:3px;border-radius:1.45rem }
.outline-size { position:absolute;pointer-events:none;z-index:11;background:#0d766924;display:grid;place-items:center;max-width:90vw }
.outline-size strong { background:#163e37;color:white;padding:.5rem 1rem;border-radius:1rem }
legend,label { font-weight:700;font-size:.9rem;margin-bottom:.6rem }
select { width:100%;display:block;margin-top:.4rem;border-radius:.7rem;background:#f1f5f3;padding:.6rem;font-weight:500 }
.choice { background:#f1f5f3 }
.choice[aria-pressed=true] { background:#163e37;color:white }
.swatch { color:white;border-radius:50%;min-height:30px;min-width:30px }
.swatch[aria-pressed=true] { outline:2px solid #163e37;outline-offset:2px }
input[type=color] { width:32px;height:32px;cursor:pointer }
</style>
