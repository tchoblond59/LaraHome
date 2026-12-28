<script setup lang="ts">
import { computed, ref } from 'vue'
import { Form, Link, router } from '@inertiajs/vue3'
import ActivationSwitch from '../Components/ActivationSwitch.vue'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'
type Item = Named & { enable: boolean; cron?: string; url?: string; scenario_command?: { id: number; command_id: number }[] }
const props = defineProps<{ section: string; commands?: Item[]; scenarios?: Item[]; scenario?: Item; command?: Item; preview: boolean }>()
const scenes = computed(() => props.section === 'scenario')
const root = computed(() => scenes.value ? '/scenario' : '/command')
const query = ref('')
const rows = computed(() => ((scenes.value ? props.scenarios : props.commands) ?? []).filter(r => r.name.toLowerCase().includes(query.value.toLowerCase())))
const origin = location.origin
function remove(item: Item) {
  if (confirm('Supprimer « ' + item.name + ' » ?')) router.post(root.value + '/delete/' + item.id)
}
</script>
<template>
  <Workspace :title="scenario?.name ?? command?.name ?? (scenes ? 'Scénarios' : 'Commandes')" :back="scenario || command ? root + 's' : '/'">
    <template v-if="!command && !scenario">
      <Form v-if="scenes" action="/scenario/create" method="post" class="entry"><label>Nouveau scénario<input name="name" required></label><button>Créer</button></Form>
      <input v-model="query" class="mt-4 max-w-sm" aria-label="Rechercher" placeholder="Rechercher…" type="search">
      <p v-if="preview" class="my-4">Aperçu local · Exécution désactivée. Les simulations sont disponibles sur le tableau.</p>
      <article v-for="item in rows" :key="item.id" class="entry">
        <div><h2>{{ item.name }}</h2><small>{{ item.cron }}</small>
          <details><summary>Raccourci</summary>
            <input v-if="item.url" aria-label="URL du raccourci" readonly :value="origin + root + '/shortcut/' + (scenes ? 'play/' : '') + item.url">
            <button v-else @click="router.post(root + '/shortcut/create' + (scenes ? '/' + item.id : ''), { id: item.id })">Créer le lien</button>
          </details>
        </div>
        <ActivationSwitch :label="'Activation · ' + item.name" :active="!!item.enable"
          :url="root + '/enable/' + item.id"
          :payload="item.enable ? {} : { [scenes ? 'enable_scenario' : 'enable_command']: 1 }" />
        <button :disabled="preview || !item.enable" @click="router.post(root + '/play/' + item.id)">Exécuter</button>
        <Link :href="root + (scenes ? '/update/' : '/edit/') + item.id">Modifier</Link>
        <button class="danger" @click="remove(item)">Supprimer</button>
      </article>
      <p v-if="!rows.length">Aucun résultat.</p>
    </template>
    <Form v-else class="panel" method="post" :action="scenario ? '/scenario/cron/edit/' + scenario.id : '/command/update/' + command?.id" v-slot="{ recentlySuccessful }">
      <label v-if="command">Nom<input name="name" required :value="command.name"></label>
      <label>Planification cron<input name="cron" placeholder="45 9 * * *" :value="(command ?? scenario)?.cron"></label>
      <button>Enregistrer</button><span v-if="recentlySuccessful" role="status">Enregistré</span>
    </Form>
    <template v-if="scenario">
      <Form class="panel" method="post" :action="'/scenario/command/add/' + scenario.id">
        <label>Commande<select name="command" required><option value="">Choisir</option><option v-for="c in commands" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
        <button>Ajouter</button>
      </Form>
      <div v-for="(step, i) in scenario.scenario_command" :key="step.id" class="entry">
        <strong>{{ i + 1 }} · {{ commands?.find(c => c.id === step.command_id)?.name ?? 'Commande introuvable' }}</strong>
        <button v-for="(label, op) in {moveUp: 'Monter', moveDown: 'Descendre', delete: 'Retirer'}" :key="op" @click="router.post('/scenario/command/' + op + '/' + scenario.id, { scenario_command: step.id, command: step.command_id }, { preserveScroll: true })">{{ label }}</button>
      </div>
    </template>
  </Workspace>
</template>
