<script setup lang="ts">
import { Form, Link, router } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
import type { Named } from '../dashboard'
defineProps<{
  widget: Named & { dashboard_id: number; sensor_id: number }
  controls?: { id: string; name: string }[]
  kind: string; config?: Record<string, string | number> | null; preview: boolean; canConfigure?: boolean
  sensors?: Named[]; periods?: { id: number; from: string; to: string; light_level: number }[]; assigned?: number[]
  power?: number; temperature?: number; mails?: { id: number; email: string }[]
  failures?: { data: { created_at: string }[]; prev_page_url?: string; next_page_url?: string }
  history?: Record<string, number | string>[]
}>()
const ranges = { delay: 'Délai (s)', lux_limit: 'Seuil (lux)', level_min: 'Minimum (%)', level_max: 'Maximum (%)', dimmer_delay: 'Transition' }
const labels: Record<string, string> = { day: 'Jour', hour: 'Heure', temp_avg: 'Moyenne (°C)', value: 'Valeur', created_at: 'Date', total: 'Détections', month: 'Mois', kwh: 'kWh', prix: 'Coût' }
function calibrate(url: string) {
  if (confirm('Envoyer la commande au volet ?')) router.post(url)
}
</script>
<template>
  <Workspace :title="widget.name" :back="'/dashboard/show/' + widget.dashboard_id">
    <div class="actions">
      <Link :href="'/widget/edit/' + widget.id">Renommer le widget</Link>
      <Link :href="'/message?sensor=' + widget.sensor_id">Voir les messages</Link>
    </div>
    <p v-if="preview" class="mt-4">Aperçu local · Les réglages enregistrés restent sur ce poste. Les envois aux appareils sont désactivés.</p>
    <template v-if="kind === 'light'">
      <Form class="panel" method="post" :action="config ? '/LaraLight/widget/configuration/' + widget.id : '/LaraLight/config/create'">
        <h2>Éclairage</h2>
        <input type="hidden" name="relay_id" :value="widget.sensor_id">
        <div class="fields">
          <label>Mode<select name="mode" :value="config?.mode ?? 'manual'"><option value="manual">Manuel</option><option value="auto">Automatique</option><option value="time">Horaire</option></select></label>
          <label v-for="(label, name) in ranges" :key="name" v-show="config || name === 'delay' || name === 'lux_limit'">{{ label }}
            <input type="number" min="0" :name="name" :value="config?.[name] ?? (name === 'level_max' ? 100 : 0)" required>
          </label>
          <label v-for="(label, name) in {lux_sensor:'Luminosité',pir_sensor:'Présence'}" :key="name">{{ label }}
            <select :name="name" :required="!!config" :value="config?.[name === 'lux_sensor' ? 'light_sensor_id' : 'pir_sensor_id'] ?? ''">
              <option value="">Choisir</option><option v-for="s in sensors" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </label>
        </div>
        <div><input id="delay" type="checkbox" name="enable_delay" :checked="!!config?.enable_delay"> <label for="delay" style="display:inline">Activer le délai</label></div>
        <button :disabled="preview && !!config">Enregistrer</button>
      </Form>
      <Form class="panel" action="/LaraLight/config/createPeriod" method="post">
        <h2>Plages horaires</h2>
        <div class="fields"><label>De<input type="time" name="from" required></label><label>À<input type="time" name="to" required></label><label>Niveau (%)<input type="number" min="0" max="100" name="light_level" required></label></div>
        <button>Créer une plage</button>
      </Form>
      <div v-for="p in periods" :key="p.id" class="entry">
        <span>{{ p.from }} – {{ p.to }} · {{ p.light_level }} %</span>
        <button v-if="config" :disabled="assigned?.includes(p.id)" @click="router.post('/LaraLight/config/assignPeriod', {relay_id: widget.sensor_id, period: p.id})">{{ assigned?.includes(p.id) ? 'Associée' : 'Associer' }}</button>
      </div>
      <Form class="panel" method="post" action="/LaraLight/config/createCommand">
        <input type="hidden" name="sensor" :value="widget.sensor_id">
        <label>Nom de la commande<input name="name" required></label>
        <label>Action<select name="type"><option value="SET_LEVEL">Régler le niveau</option><option value="SWITCH_OFF_ALL">Tout éteindre</option><option value="SWITCH_ON_ALL">Tout allumer</option></select></label>
        <label>Niveau (%)<input type="number" name="value" min="0" max="100" value="100" required></label><button>Créer la commande</button>
      </Form>
    </template>
    <template v-if="kind === 'shutter'">
      <div class="panel"><h2>Volet</h2><p>{{ power ?? '—' }} W · {{ temperature ?? '—' }} °C</p>
        <div class="actions">
          <button :disabled="preview" @click="calibrate('/SSRollerShutter/calibrate/' + widget.sensor_id)">Calibrer</button>
          <button :disabled="preview" @click="calibrate('/SSRollerShutter/endstop/' + widget.sensor_id)">Fin de course</button>
        </div>
      </div>
      <Form class="panel" method="post" :action="'/SSRollerShutter/addCommande/' + widget.sensor_id">
        <label>Nom<input name="nom" required></label>
        <label>Action<select name="commande"><option value="29">Ouvrir</option><option value="30">Fermer</option></select></label><button>Créer la commande</button>
      </Form>
    </template>
    <template v-if="kind === 'relay'">
      <Form v-if="canConfigure" class="panel" method="post" :action="'/SSRelay/update/' + widget.sensor_id">
        <label>Fonctionnement<select name="type" :value="config?.type ?? 'default'"><option value="default">Standard</option><option value="temporisé">Temporisé</option></select></label>
        <label>Délai<input type="number" name="delay" min="0" :value="config?.delay"></label><button>Enregistrer</button>
      </Form>
      <Form class="panel" method="post" :action="'/SSRelay/action/create/' + widget.id">
        <label>Nom<input name="name" required></label><label>État<select name="command"><option value="1">Allumer</option><option value="0">Éteindre</option></select></label><button>Créer la commande</button>
      </Form>
    </template>
    <template v-if="kind === 'temperature'">
      <Form class="panel" method="post" :action="'/update/sstemp/' + widget.sensor_id">
        <label>Seuil (°C)<input type="number" step="any" name="temp_lim" :value="config?.limit"></label>
        <label>Ajouter un destinataire<input type="email" name="mail"></label><button>Enregistrer</button>
      </Form>
      <div v-for="m in mails" :key="m.id" class="entry"><span>{{ m.email }}</span><button class="danger" @click="router.post('/delete/sstemp/mail/' + m.id)">Retirer</button></div>
    </template>
    <Form v-if="kind === 'counter' && !config" class="panel" method="post" :action="'/widgets/cycles/' + widget.id + '/config'">
      <h2>Compteur de cycles</h2>
      <p>Créez la configuration avant de recevoir les cycles. Cette étape ne commande pas la porte.</p>
      <button>Créer la configuration</button>
    </Form>
    <template v-if="kind === 'counter' && config">
      <Form class="panel" method="post" :action="'/widget/infos/' + config.id">
        <h2>{{ config.nb_cycles }} cycles</h2>
        <div class="fields">
          <label>Temps d’ouverture<input type="number" required name="tempsouv" :value="config.temps_ouverture"></label>
          <label>Intervalle<input type="number" required name="intervalcycle" :value="config.interval_cyclage"></label>
          <label>Erreurs maximum<input type="number" required name="nberreur" :value="config.nb_erreurs_max"></label>
        </div>
        <label>Commentaire<input name="commentaire" required :value="config.commentaire"></label><button :disabled="preview">Envoyer la configuration</button>
      </Form>
      <div class="panel">
        <div class="actions">
          <button v-for="control in controls" :key="control.id" :disabled="preview"
            @click="router.post('/widget/commande/' + config.id, { action: control.id })">{{ control.name }}</button>
        </div>
        <h2>Erreurs</h2><p v-for="(e,i) in failures?.data" :key="i">{{ new Date(e.created_at).toLocaleString('fr-FR') }}</p>
        <Link v-if="failures?.prev_page_url" :href="failures.prev_page_url">Précédent</Link><Link v-if="failures?.next_page_url" :href="failures.next_page_url">Suivant</Link>
      </div>
    </template>
    <section v-if="history" class="panel overflow-auto">
      <h2>Historique</h2><p v-if="!history.length">Aucune mesure.</p>
      <table v-else><thead><tr><th v-for="key in Object.keys(history[0])" :key="key">{{ labels[key] ?? key }}</th></tr></thead>
        <tbody><tr v-for="(row,i) in history" :key="i"><td v-for="(value,key) in row" :key="key">{{ key === 'created_at' ? new Date(value).toLocaleString('fr-FR') : value }}</td></tr></tbody>
      </table>
    </section>
  </Workspace>
</template>
