<script setup lang="ts">
import { Activity, Thermometer } from '@lucide/vue'
import type { Widget } from '../dashboard'

defineProps<{ item: Widget }>()
</script>

<template>
  <div class="my-auto py-3">
    <template v-if="item.component === 'thermometer'">
      <Thermometer class="mb-2" aria-hidden="true"/>
      <strong class="text-2xl">{{ item.value == null ? 'Inconnue' : item.value.toLocaleString('fr-FR') + ' °C' }}</strong>
      <p v-if="item.humidity != null" class="text-sm">Humidité {{ item.humidity.toLocaleString('fr-FR') }} %</p>
    </template>
    <template v-else>
      <Activity class="mb-2" aria-hidden="true"/>
      <strong class="text-2xl">{{ item.value == null ? 'Inconnue' : item.value === 1 ? 'Détectée' : 'Aucune' }}</strong>
    </template>
    <p class="text-sm">{{ item.description }}</p>
  </div>
</template>
