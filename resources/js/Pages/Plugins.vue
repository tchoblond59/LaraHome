<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
defineProps<{ plugins: { id: number; composer_name: string; name: string; description: string; enable: boolean; installed: boolean; supported: boolean }[] }>()
</script>
<template>
  <Workspace title="Plugins">
    <p>Installer les paquets avec Composer sur le serveur, puis activer les plugins ici.</p>
    <button class="mt-4" @click="router.post('/plugins/discover')">Détecter les plugins installés</button>
    <article v-for="p in plugins" :key="p.id" class="entry">
      <div><h2>{{ p.name }}</h2><small>{{ p.composer_name }}</small>{{ p.description }}</div>
      <button v-if="p.installed && p.supported" @click="router.post('/plugins/' + (p.enable ? 'disable' : 'enable'), { plugin: p.id }, { preserveScroll: true })">{{ p.enable ? 'Désactiver' : 'Activer' }}</button>
      <span v-else-if="p.installed">Adaptateur indisponible</span><code v-else>composer require {{ p.composer_name }}</code>
    </article>
    <a class="mt-6 inline-block" href="/plugins/export" download="plugins.json">Exporter le catalogue</a>
  </Workspace>
</template>
