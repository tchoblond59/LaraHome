<script setup lang="ts">
import { ref } from 'vue'
import { Form, router } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
type Choice = { id: string; name: string; uri: string; type: string }
const props = defineProps<{ preview: boolean; connected: boolean; csrf: string; device?: string; track?: string; devices: Choice[]; tracks: Choice[]; playlists: Choice[] }>()
const results = ref<Choice[]>([])
const query = ref('')
const type = ref('track')
const feedback = ref('')
async function search() {
  feedback.value = 'Recherche…'
  results.value = []
  try {
    const response = await fetch('/spotify/search/' + type.value, {
      method: 'POST', headers: { 'X-CSRF-TOKEN': props.csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ ['search_' + type.value]: query.value }),
    })
    if (!response.ok) throw new Error()
    results.value = await response.json()
    feedback.value = results.value.length ? '' : 'Aucun résultat.'
  } catch { feedback.value = 'Recherche indisponible. Vérifie la connexion Spotify.' }
}
</script>
<template>
  <Workspace title="Spotify">
    <p v-if="preview">Connexion externe désactivée dans l’aperçu local.</p>
    <a v-else-if="!connected" class="button" href="/spotify">Connecter Spotify</a>
    <template v-else>
      <Form class="panel" action="/spotify/updateDefaultDevice" method="post">
        <label>Appareil<select name="spotify_device_id" :value="device" required><option v-for="d in devices" :key="d.id" :value="d.id">{{ d.name }}</option></select></label>
        <button>Enregistrer l’appareil</button>
      </Form>
      <form class="panel" @submit.prevent="search">
        <label>Rechercher<input v-model="query" required type="search"></label>
        <select v-model="type" aria-label="Catégorie"><option value="track">Titres</option><option value="playlist">Playlists</option></select>
        <button>Rechercher</button><p role="status">{{ feedback }}</p>
      </form>
      <section v-for="(items, title) in { Résultats: results, 'Écoutes récentes': tracks, Playlists: playlists }" :key="title">
        <h2 v-if="items.length" class="mt-6">{{ title }}</h2>
        <div v-for="(item, i) in items" :key="i" class="entry">
          <strong>{{ item.name }}</strong>
          <button v-if="item.type === 'track'" :disabled="item.uri === track" @click="router.post('/spotify/updateDefaultTrack', {spotify_track_id: item.uri})">Titre par défaut</button>
          <button @click="router.post('/spotify/command/create', {type: item.type, uri: item.uri, name: item.name})">Créer une commande</button>
        </div>
      </section>
    </template>
  </Workspace>
</template>
