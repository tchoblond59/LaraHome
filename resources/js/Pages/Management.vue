<script setup lang="ts">
import { computed, ref } from 'vue'
import { Form, Link, router } from '@inertiajs/vue3'
import ActivationSwitch from '../Components/ActivationSwitch.vue'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'

const sections = {
  user: ['Utilisateurs', 'Utilisateur', '/user', '/user/create'],
  sensors: ['Capteurs', 'Capteur', '/sensor', '/sensor/add'],
  permission: ['Permissions', 'Permission', '/permission', '/permission/store'],
  role: ['Rôles', 'Rôle', '/role', '/role/store'],
  widgets: ['Widgets', 'Widget', '/widget', ''],
}
type Row = Named & { email?: string; is_active?: boolean; dashboards?: number; widgets?: number; scenario_widgets?: number; alerts?: number; roles?: Named[]; permissions?: Named[]; node_address?: number; sensor_address?: number; device_type?: string; dashboard_id?: number }
const props = defineProps<{
  section: keyof typeof sections; action: string; admin: boolean; accountId: number
  sensors?: Row[]; users?: Row[]; roles?: Row[]; permissions?: Row[]
  user?: Row; sensor?: Row; permission?: Row; role?: Row; widget?: Row
  plugins?: { name: string; device_type: string }[]
}>()
const spec = computed(() => sections[props.section])
const root = computed(() => spec.value[2])
const list = computed(() => props.section === 'sensors' ? '/sensors' : root.value)
const current = computed(() => props.user ?? props.sensor ?? props.permission ?? props.role ?? props.widget)
const search = ref('')
const rows = computed(() => (props.users ?? props.sensors ?? props.roles ?? props.permissions ?? [])
  .filter(row => [row.name, row.email, row.device_type, row.node_address, row.sensor_address].join(' ').toLowerCase().includes(search.value.toLowerCase())))
const relation = computed(() => props.user ? 'Role' : 'Permission')
function remove(row: Row) {
  if (confirm('Supprimer « ' + row.name + ' » et ses associations ?')) router.post(root.value + '/delete/' + row.id)
}
const dialog = ref<HTMLDialogElement>()
const target = ref<Row>()
const confirmation = ref('')
const error = ref('')
const deleting = ref(false)

function askDelete(row: Row) {
  target.value = row
  confirmation.value = error.value = ''
  dialog.value?.showModal()
}
function deleteAccount() {
  const row = target.value
  if (!row || deleting.value || confirmation.value !== row.email) return
  deleting.value = true
  router.post('/user/delete/' + row.id, {
    confirmation: confirmation.value,
    counts: { dashboards: row.dashboards ?? 0, widgets: row.widgets ?? 0,
      scenario_widgets: row.scenario_widgets ?? 0, alerts: row.alerts ?? 0 },
  }, {
    preserveScroll: true,
    onSuccess: () => dialog.value?.close(),
    onError: errors => {
      error.value = String(Object.values(errors)[0])
      confirmation.value = ''
      target.value = props.users?.find(user => user.id === row.id)
      if (!target.value) dialog.value?.close()
    },
    onFinish: () => { deleting.value = false },
  })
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
      <p v-if="section === 'user'" class="mt-4">Désactiver un compte coupe son accès et conserve ses tableaux de bord et ses alertes. Tu peux le réactiver ici.</p>
      <article v-for="row in rows" :key="row.id" class="entry">
        <div><h2>{{ row.name }}</h2><small>{{ row.email }} {{ row.roles?.map(r => r.name).join(' · ') }}</small>
          <small v-if="section === 'sensors'">Nœud {{ row.node_address }} · Capteur {{ row.sensor_address }} · {{ row.device_type }}</small>
        </div>
        <Link :href="root + (section === 'sensors' ? '/update/' : '/edit/') + row.id">Modifier</Link>
        <template v-if="section === 'user'">
          <span v-if="row.id === accountId">Mon compte · Actif</span>
          <template v-else-if="admin">
            <div class="actions">
              <ActivationSwitch :active="!!row.is_active" :label="'Compte actif · ' + row.email"
                :url="'/user/status/' + row.id" :payload="{ active: row.is_active ? 0 : 1 }" />
              {{ row.is_active ? 'Actif' : 'Désactivé' }}
            </div>
            <button class="danger" @click="askDelete(row)">Supprimer définitivement</button>
          </template>
        </template>
        <button v-else-if="section !== 'role' || row.name !== 'admin'" class="danger" @click="remove(row)">Supprimer</button>
      </article>
      <dialog v-if="section === 'user'" ref="dialog" aria-labelledby="delete-title" @cancel="deleting && $event.preventDefault()">
        <form @submit.prevent="deleteAccount">
          <h2 id="delete-title">Supprimer définitivement {{ target?.name }} ?</h2>
          <p>Cette opération est irréversible. Le compte, ses accès et les éléments suivants seront supprimés.</p>
          <ul>
            <li>Tableaux de bord · {{ target?.dashboards }}</li>
            <li>Widgets de capteurs · {{ target?.widgets }}</li>
            <li>Widgets de scénarios · {{ target?.scenario_widgets }}</li>
            <li>Destinataires SSTemp associés à cette adresse · {{ target?.alerts ?? 0 }}</li>
          </ul>
          <p>Les capteurs, scénarios, automatisations et historiques seront conservés.</p>
          <label>Recopie l’adresse <strong>{{ target?.email }}</strong> pour confirmer
            <input v-model="confirmation" required autocomplete="off" autocapitalize="none" spellcheck="false">
          </label>
          <p v-if="error" role="alert">{{ error }}</p>
          <div class="actions">
            <button type="button" autofocus :disabled="deleting" @click="dialog?.close()">Annuler</button>
            <button class="danger" :disabled="deleting || !confirmation || confirmation !== target?.email">Supprimer définitivement</button>
          </div>
        </form>
      </dialog>
      <p v-if="!rows.length" class="mt-6">Aucun résultat.</p>
    </template>
    <template v-else>
      <Form class="panel" method="post" :action="current ? root + '/update/' + current.id : spec[3]" v-slot="{ processing, recentlySuccessful }">
        <label>Nom<input name="name" required :readonly="section === 'role' && current?.name === 'admin'" :value="current?.name"></label>
        <div v-if="section === 'user'" class="fields">
          <label>E-mail<input type="email" name="email" required :value="user?.email" autocomplete="email"></label>
          <label>{{ user ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' }}<input type="password" name="password" autocomplete="new-password" :required="!user"></label>
        </div>
        <div v-if="section === 'sensors'" class="fields">
          <label v-if="!sensor">Plugin<select name="device_type" required><option value="">Choisir</option><option v-for="p in plugins" :key="p.device_type" :value="p.device_type">{{ p.name }}</option></select></label>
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

<style scoped>
dialog { margin: auto; width: min(32rem, 94vw); border-radius: 1rem; color: inherit; overflow-wrap: anywhere; }
dialog::backdrop { background: rgb(9 34 31 / 55%); }
dialog form { display: grid; gap: 1rem; padding: 1.4rem; }
dialog ul { background: #f2f6f5; padding: .8rem 1rem; border-radius: .6rem; }
dialog button:disabled { opacity: .5; cursor: not-allowed; }
</style>
