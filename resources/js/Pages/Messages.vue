<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'
type Reading = { id: number; created_at: string; node_address: number; sensor_address: number; command: number; type: number; ack: number; value: string }
defineProps<{ messages: { data: Reading[]; current_page: number; prev_page_url?: string; next_page_url?: string }
  sensors: Named[]; filters: Record<string, string>; tab_commands: string[]; tab_types: string[] }>()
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
      <table><thead><tr><th>Date</th><th>Nœud / capteur</th><th>Commande</th><th>Type</th><th>ACK</th><th>Valeur</th></tr></thead>
        <tbody><tr v-for="m in messages.data" :key="m.id"><td>{{ new Date(m.created_at).toLocaleString('fr-FR') }}</td><td>{{ m.node_address }} / {{ m.sensor_address }}</td><td>{{ tab_commands[m.command] ?? m.command }}</td><td>{{ tab_types[m.type] ?? m.type }}</td><td>{{ m.ack }}</td><td>{{ m.value }}</td></tr></tbody>
      </table>
      <p v-if="!messages.data.length">Aucun message.</p>
    </div>
    <nav aria-label="Pagination des messages" class="actions mt-5"><Link v-if="messages.prev_page_url" :href="messages.prev_page_url">Précédent</Link><span aria-current="page">Page {{ messages.current_page }}</span><Link v-if="messages.next_page_url" :href="messages.next_page_url">Suivant</Link></nav>
  </Workspace>
</template>
