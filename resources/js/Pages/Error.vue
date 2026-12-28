<script setup lang="ts">
import Workspace from '../Components/Workspace.vue'
defineProps<{ code: number }>()
</script>
<template><Workspace :title="code === 403 ? 'Accès refusé' : 'Page introuvable'"><p>Erreur {{ code }}</p></Workspace></template>
