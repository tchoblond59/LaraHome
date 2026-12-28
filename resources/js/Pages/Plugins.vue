<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import ActivationSwitch from '../Components/ActivationSwitch.vue'
import Workspace from '../Components/Workspace.vue'
defineProps<{ plugins: { id: number; composer_name: string; name: string; description: string; enable: boolean; installed: boolean; supported: boolean }[] }>()
</script>
<template>
  <Workspace title="Plugins">
    <p>Installer les paquets avec Composer puis compiler leur interface avec npm run build avant de les activer ici.</p>
    <button class="mt-4" @click="router.post('/plugins/discover')">Détecter les plugins installés</button>
    <article v-for="p in plugins" :key="p.id" class="entry">
      <div><h2>{{ p.name }}</h2><small>{{ p.composer_name }}</small>{{ p.description }}</div>
      <ActivationSwitch v-if="p.installed && p.supported" :label="'Activation · ' + p.name" :active="!!p.enable"
        :url="'/plugins/' + (p.enable ? 'disable' : 'enable')" :payload="{ plugin: p.id }" />
      <span v-else-if="p.installed">Plugin incompatible</span><code v-else>composer require {{ p.composer_name }}</code>
    </article>
    <a class="mt-6 inline-block" href="/plugins/export" download="plugins.json">Exporter le catalogue</a>
  </Workspace>
</template>
