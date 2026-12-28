<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import SiteHeader from './SiteHeader.vue'
defineProps<{ title: string; back?: string }>()
const page = usePage<{ userName: string; csrf: string; notice?: string }>()
</script>
<template>
  <Head :title="title + ' · LaraHome'" />
  <SiteHeader v-if="page.props.userName" :user-name="page.props.userName" :csrf="page.props.csrf" />
  <main class="workspace">
    <Link :href="back || '/'">← {{ back ? 'Retour' : 'LaraHome' }}</Link>
    <h1 class="my-4">{{ title }}</h1>
    <p v-if="page.props.notice" role="status">{{ page.props.notice }}</p>
    <div v-if="Object.keys(page.props.errors).length" role="alert" class="rounded-xl p-3">
      <p v-for="error in page.props.errors" :key="String(error)">{{ error }}</p>
    </div>
    <slot />
  </main>
</template>
