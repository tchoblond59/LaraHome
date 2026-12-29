<script setup lang="ts">
import { Form, Link, router } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import { connectReverb } from '../reverb'
import MessageDescription, { type Description } from '../Components/MessageDescription.vue'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'
type Reading = { description?: Description; id: number; created_at: string; node_address: number; sensor_address: number; command: number; type: number; ack: number; value: string }
const props = defineProps<{
  csrf: string; reverbKey?: string; source?: Pick<Reading, 'node_address' | 'sensor_address'>
  dateRange?: [string, string]; messages: { per_page: number; data: Reading[]; current_page: number; prev_page_url?: string; next_page_url?: string }
  sensors: Named[]; filters: Record<string, string>; tab_commands: string[]; tab_types: string[] }>()
const status = ref('')
const incoming = ref<Reading[]>([])
const merged = computed(() => {
  const unique = new Map([...props.messages.data, ...incoming.value].map(row => [Number(row.id), row]))
  return [...unique.values()].sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at) || b.id - a.id)
})
const rows = computed(() => merged.value.slice(0, props.messages.per_page))
const next = computed(() => {
  if (props.messages.next_page_url) return props.messages.next_page_url
  if (merged.value.length <= props.messages.per_page || !incoming.value.length) return
  const url = new URL(location.href)
  url.searchParams.set('page', '2')
  return url.pathname + url.search
})

watch([() => props.messages.current_page, () => props.reverbKey, () => props.csrf, () => JSON.stringify(props.filters)] as const,
  ([page, key, csrf], _, cleanup) => {
    incoming.value = []
    status.value = ''
    if (page !== 1 || !key) return
    const echo = connectReverb(key, csrf)
    const connection = echo.connector.pusher.connection
    status.value = 'Connexion…'
    connection.bind('state_change', ({ current }: { current: string }) => {
      status.value = ['connecting', 'connected'].includes(current) ? 'Connexion…' : 'Hors ligne'
    })
    echo.private('messages')
      .listen('.message.received', (row: Reading) => {
        const { source, filters, dateRange } = props
        if (source && (+source.node_address !== row.node_address || +source.sensor_address !== row.sensor_address)) return
        for (const field of ['command', 'type'] as const) {
          const value = filters[field]
          if (value != null && value !== '' && Number(value) !== row[field]) return
        }
        const time = Date.parse(row.created_at)
        if (dateRange && (time < Date.parse(dateRange[0]) || time > Date.parse(dateRange[1]))) return
        if (incoming.value.some(item => item.id === row.id)) return
        incoming.value = [row, ...incoming.value].slice(0, props.messages.per_page + 1)
      })
      .subscribed(() => {
        status.value = 'En direct'
        // Catch up after opening the page or reconnecting without losing frames in flight.
        router.reload({ only: ['messages'] })
      })
      .error(() => { status.value = 'Hors ligne' })
    cleanup(() => {
      connection.unbind('state_change')
      echo.disconnect()
    })
  }, { immediate: true })
</script>
<template>
  <Workspace title="Messages MySensors">
    <Form method="get" action="/message" class="panel">
      <div class="fields">
        <label>Capteur<select name="sensor" :value="filters.sensor || ''"><option value="">Tous</option><option v-for="s in sensors" :key="s.id" :value="s.id">{{ s.name }}</option></select></label>
        <label v-for="(choices, key) in {command: tab_commands, type: tab_types}" :key="key">{{ key === 'type' ? 'Type' : 'Commande' }}
          <select :name="key" :value="filters[key] ?? ''"><option value="">Tous</option><option v-for="(label, i) in choices" :key="i" :value="i">{{ label }}</option></select>
        </label>
      </div>
      <div class="fields"><label>Du<input type="datetime-local" name="dateL" :value="filters.dateL"></label><label>Au<input type="datetime-local" name="dateN" :value="filters.dateN"></label></div>
      <div class="actions"><button>Filtrer</button><Link href="/message">Effacer</Link></div>
    </Form>
    <div class="panel overflow-auto">
      <p v-if="status" role="status">{{ status }}</p>
      <table><thead><tr><th>Date</th><th>Nœud / capteur</th><th>Commande</th><th>Type</th><th>ACK</th><th>Description</th><th>Valeur brute</th></tr></thead>
        <tbody><tr v-for="m in rows" :key="m.id"><td>{{ new Date(m.created_at).toLocaleString('fr-FR') }}</td><td>{{ m.node_address }} / {{ m.sensor_address }}<div>{{ m.description?.sensor }}</div></td><td>{{ tab_commands[m.command] ?? m.command }}</td><td>{{ tab_types[m.type] ?? m.type }}</td><td>{{ m.ack }}</td><td>
          <MessageDescription v-if="m.description" :description="m.description" />
          <span v-else>—</span>
        </td><td>{{ m.value }}</td></tr></tbody>
      </table>
      <p v-if="!rows.length">Aucun message.</p>
    </div>
    <nav aria-label="Pagination des messages" class="actions mt-5"><Link v-if="messages.prev_page_url" :href="messages.prev_page_url">Précédent</Link><span aria-current="page">Page {{ messages.current_page }}</span><Link v-if="next" :href="next">Suivant</Link></nav>
  </Workspace>
</template>
