<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Workspace from './Workspace.vue'
import type { Named } from '../dashboard'
defineProps<{ widget: Named & { dashboard_id: number; sensor_id: number }; preview: boolean }>()
</script>
<template>
  <Workspace :title="widget.name" :back="'/dashboard/show/' + widget.dashboard_id">
    <div class="actions">
      <Link :href="'/widget/edit/' + widget.id">Renommer le widget</Link>
      <Link :href="'/message?sensor=' + widget.sensor_id">Voir les messages</Link>
    </div>
    <p v-if="preview" class="mt-4">Aperçu local · Les réglages enregistrés restent sur ce poste. Les envois aux appareils sont désactivés.</p>
    <slot/>
  </Workspace>
</template>
