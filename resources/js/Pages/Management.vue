<script setup lang="ts">
import { computed, ref } from 'vue'
import { Form, Link, router } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'

const sections = {
  user: ['Utilisateurs', 'Utilisateur', '/user', '/user/create'],
  sensors: ['Capteurs', 'Capteur', '/sensor', '/sensor/add'],
  permission: ['Permissions', 'Permission', '/permission', '/permission/store'],
  role: ['Rôles', 'Rôle', '/role', '/role/store'],
  widgets: ['Widgets', 'Widget', '/widget', ''],
}
type Row = Named & { email?: string; roles?: Named[]; permissions?: Named[]; node_address?: number; sensor_address?: number; classname?: string; dashboard_id?: number }
const props = defineProps<{
  section: keyof typeof sections; action: string; admin: boolean
  sensors?: Row[]; users?: Row[]; roles?: Row[]; permissions?: Row[]
  user?: Row; sensor?: Row; permission?: Row; role?: Row; widget?: Row
  plugins?: (Named & { widget_class_name: string })[]
}>()
const spec = computed(() => sections[props.section])
const root = computed(() => spec.value[2])
const list = computed(() => props.section === 'sensors' ? '/sensors' : root.value)
const current = computed(() => props.user ?? props.sensor ?? props.permission ?? props.role ?? props.widget)
const search = ref('')
const rows = computed(() => (props.users ?? props.sensors ?? props.roles ?? props.permissions ?? [])
  .filter(row => [row.name, row.email, row.classname, row.node_address, row.sensor_address].join(' ').toLowerCase().includes(search.value.toLowerCase())))
const relation = computed(() => props.user ? 'Role' : 'Permission')
function remove(row: Row) {
  if (confirm('Supprimer « ' + row.name + ' » et ses associations ?')) router.post(root.value + '/delete/' + row.id)
}
</script>
<template>
  <Workspace :title="action === 'index' ? spec[0] : spec[1] + ' · ' + (current?.name ?? 'Création')"
    :back="action === 'index' || (user && !admin) ? '/' : widget ? '/dashboard/show/' + widget.dashboard_id : list">
    <template v-if="action === 'index'">
      <div class="actions">
        <input v-model="search" type="search" class="max-w-sm" aria-label="Filtrer" placeholder="Rechercher…">
        <Link class="button" :href="section === 'sensors' ? '/sensor/add' : root + '/create'">Ajouter</Link>
      </div>
      <article v-for="row in rows" :key="row.id" class="entry">
        <div><h2>{{ row.name }}</h2><small>{{ row.email }} {{ row.roles?.map(r => r.name).join(' · ') }}</small>
          <small v-if="section === 'sensors'">Nœud {{ row.node_address }} · Capteur {{ row.sensor_address }} · {{ row.classname?.split('\\').pop() }}</small>
        </div>
        <Link :href="root + (section === 'sensors' ? '/update/' : '/edit/') + row.id">Modifier</Link>
        <button v-if="section !== 'user'" class="danger" @click="remove(row)">Supprimer</button>
      </article>
      <p v-if="!rows.length" class="mt-6">Aucun résultat.</p>
    </template>
    <template v-else>
      <Form class="panel" method="post" :action="current ? root + '/update/' + current.id : spec[3]" v-slot="{ processing, recentlySuccessful }">
        <label>Nom<input name="name" required :value="current?.name"></label>
        <div v-if="section === 'user'" class="fields">
          <label>E-mail<input type="email" name="email" required :value="user?.email" autocomplete="email"></label>
          <label>{{ user ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' }}<input type="password" name="password" autocomplete="new-password" :required="!user"></label>
        </div>
        <div v-if="section === 'sensors'" class="fields">
          <label v-if="!sensor">Plugin<select name="classname" required><option value="">Choisir</option><option v-for="p in plugins" :key="p.id" :value="p.widget_class_name">{{ p.name }}</option></select></label>
          <label>Nœud<input name="node_address" type="number" required :value="sensor?.node_address"></label>
          <label>Capteur<input name="sensor_address" type="number" required :value="sensor?.sensor_address"></label>
        </div>
        <button :disabled="processing">Enregistrer</button><span v-if="recentlySuccessful" role="status">Enregistré</span>
      </Form>
      <section v-if="admin && (user || role)" class="panel">
        <h2>{{ user ? 'Rôles' : 'Permissions' }}</h2>
        <div v-for="r in user?.roles ?? role?.permissions" :key="r.id" class="actions">
          {{ r.name }} <button class="danger" @click="router.post(root + '/delete' + relation + '/' + current?.id, { [user ? 'role_id' : 'permission_id']: r.id })">Retirer</button>
        </div>
        <Form v-if="(roles ?? permissions)?.length" :action="root + '/add' + relation + '/' + current?.id" method="post" class="actions">
          <select :aria-label="user ? 'Rôle' : 'Permission'" :name="user ? 'role' : 'permission'" required><option v-for="r in roles ?? permissions" :key="r.id" :value="r.id">{{ r.name }}</option></select>
          <button>Ajouter</button>
        </Form>
      </section>
    </template>
  </Workspace>
</template>
