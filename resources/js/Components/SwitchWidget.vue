<script setup lang="ts">
import { computed } from 'vue'
import type { Change, Widget } from '../dashboard'

const props = defineProps<{ item: Widget; busy: boolean }>()
const emit = defineEmits<{ change: [change: Change] }>()
const on = computed(() => props.item.value === 1)
const command = computed(() => props.item.actions?.find(a => a.id === (on.value ? 'off' : 'on')))
</script>

<template>
  <div class="my-auto flex items-center justify-between gap-2 py-3">
    <strong class="text-xl">{{ item.value == null ? 'État inconnu' : on ? 'Allumé' : 'Éteint' }}</strong>
    <button class="switch" role="switch" :aria-checked="on" :aria-label="item.name" :title="command?.name"
      :disabled="busy || !command" @click="command && emit('change', { action: command.id })"><span/></button>
  </div>
</template>
