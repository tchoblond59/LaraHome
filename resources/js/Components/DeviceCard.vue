<script setup lang="ts">
import { computed } from 'vue'
import { provideWidget, WidgetFrame, type Change, type Widget } from '@larahome/sdk'
import { provider, widget } from '../plugins'

const props = defineProps<{ item: Widget; editing: boolean; busy: boolean; preview: boolean }>()
const emit = defineEmits<{ change: [change: Change]; remove: [] }>()
const plugin = computed(() => provider(props.item.plugin))
provideWidget({
  get item() { return props.item },
  get busy() { return props.busy || props.editing },
  get preview() { return props.preview },
  send: change => emit('change', change),
})
</script>
<template>
  <WidgetFrame :item="item" :editing="editing" :busy="busy" @remove="emit('remove')"
    :title="plugin?.title?.(item) ?? item.name" :frame-class="plugin?.frameClass?.(item)">
    <component :is="widget(item.plugin, item.component)" />
  </WidgetFrame>
</template>
