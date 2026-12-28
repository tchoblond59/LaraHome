<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps<{
  label: string
  active: boolean
  url: string
  payload: Record<string, number>
}>()
const saving = ref(false)

function toggle(event: Event) {
  const input = event.target as HTMLInputElement
  if (saving.value) return
  saving.value = true
  router.post(props.url, props.payload, {
    preserveScroll: true,
    onFinish: () => {
      saving.value = false
      input.checked = props.active
    },
  })
}
</script>

<template>
  <label class="activation" :title="saving ? 'Enregistrement…' : active ? 'Actif' : 'Inactif'">
    <input type="checkbox" switch role="switch" :aria-label="label" :checked="active"
      :disabled="saving" :aria-busy="saving" @change="toggle">
  </label>
</template>

<style scoped>
.workspace .activation {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 44px;
  min-height: 44px;
  cursor: pointer;
}
.activation input {
  appearance: none;
  width: 38px;
  height: 22px;
  border-radius: 20px;
  padding: 3px;
  background: #737d7a;
  cursor: inherit;
  transition: background-color .15s;
}
.activation input::before {
  content: '';
  display: block;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: white;
  transition: transform .15s;
}
.activation input:checked { background: #087364; }
.activation input:checked::before { transform: translateX(16px); }
.activation input:disabled { cursor: progress; }
@media (prefers-reduced-motion: reduce) {
  .activation input, .activation input::before { transition: none; }
}
@media (forced-colors: active) {
  .activation input { appearance: auto; }
  .activation input::before { display: none; }
}
</style>
