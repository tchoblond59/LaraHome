<script setup lang="ts">
import { Activity, Blinds, Info, Lightbulb, Power, Repeat, Thermometer, Zap } from '@lucide/vue'
import { computed } from 'vue'

export type Description = {
  sensor?: string
  severity: number
  ambiguous: boolean
  matches: { id: string; plugin: string; title: string; icon: string; severity: number; priority: number }[]
}
const props = defineProps<{ description: Description }>()
const main = computed(() => props.description.matches[0])
const icons = new Map(Object.entries({
  activity: Activity, blinds: Blinds, info: Info, lightbulb: Lightbulb, power: Power,
  repeat: Repeat, thermometer: Thermometer, zap: Zap,
}))
const levels = ['Information', 'Avertissement', 'Erreur']
</script>

<template>
  <div class="interpretation">
    <strong v-if="description.severity" :class="{ error: description.severity === 2 }">
      {{ levels[description.severity] }}
    </strong>
    <div><component :is="icons.get(main.icon) ?? Info" :size="16" aria-hidden="true" /> {{ main.title }}</div>
    <small v-if="description.matches.length === 1">{{ main.plugin }}</small>
    <details v-else>
      <summary>{{ main.plugin }} · {{ description.matches.length }} interprétations</summary>
      <p v-if="description.ambiguous">Plusieurs interprétations ont la même priorité.</p>
      <ul>
        <li v-for="match in description.matches" :key="match.id">
          <b>{{ match.plugin }}</b> ({{ match.priority }}) · {{ match.title }}
          <span v-if="match.severity"> · {{ levels[match.severity] }}</span>
        </li>
      </ul>
    </details>
  </div>
</template>

<style scoped>
.interpretation { min-width: 13rem; white-space: normal; overflow-wrap: anywhere; }
svg { display: inline; vertical-align: middle; }
summary { cursor: pointer; font-size: .85rem; }
ul { padding-inline-start: 1rem; list-style: disc; }
strong { color: #a16207; }
strong.error { color: #b91c1c; }
</style>
