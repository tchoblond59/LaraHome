<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Settings2, Trash2 } from '@lucide/vue'
import { icons, type Widget } from '../dashboard'

defineProps<{ item: Widget; editing: boolean; busy: boolean; title: string; frameClass?: string }>()
const emit = defineEmits<{ remove: [] }>()
</script>
<template>
  <article class="device" :data-tall="item.height > 1" :style="item.color ? { '--accent': item.color } : {}" :data-tinted="!!item.color" :class="frameClass" :aria-busy="busy">
    <div class="flex items-start justify-between gap-2">
      <div class="flex min-w-0 items-center gap-2">
        <span v-if="item.icon" class="custom-icon"><component :is="icons[item.icon][0]" :size="21"/></span>
        <div class="min-w-0">
        <p class="text-xs font-semibold text-stone-600">{{ item.label ?? 'Indisponible' }}</p>
        <h3 class="mt-1 text-lg leading-tight font-extrabold wrap-anywhere">{{ title }}</h3>
        </div>
      </div>
      <button v-if="editing" class="icon text-red-800" :aria-label="'Retirer ' + item.name" @click="emit('remove')"><Trash2 :size="18"/></button>
      <Link v-else-if="item.settings" :href="item.settings" class="icon" :aria-label="'Réglages de ' + item.name"><Settings2 :size="17"/></Link>
    </div>
    <slot/>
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
.icon:hover { background:#d3e6df }
.custom-icon { flex:none; padding:.55rem; color:white; border-radius:14px }
.device[data-tinted=true] { background:linear-gradient(130deg,color-mix(in srgb,var(--accent) 18%,white),white); border-color:color-mix(in srgb,var(--accent) 42%,#eee); box-shadow:inset 4px 0 var(--accent) }
.device[data-tinted=true] :deep(input) { accent-color:color-mix(in srgb,var(--accent) 78%,black) }
.device[data-tinted=true] :deep(.switch[aria-checked=true]) { background:color-mix(in srgb,var(--accent) 78%,black) }
.custom-icon { background:color-mix(in srgb,var(--accent,#15564c) 64%,black) }
.device[data-tall=true] :deep(svg[aria-hidden=true]:not(.lucide)) { width:clamp(90px,45%,190px);height:auto }
.device[data-tall=true] > :deep(div:nth-child(2)) { flex-direction:column;justify-content:center;gap:1.25rem;margin-block:auto }
.device[data-tall=true] :deep(strong) { font-size:1.65rem;line-height:1.25 }
</style>
