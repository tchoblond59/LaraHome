<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Blocks, Cpu, House, LogOut, Workflow } from '@lucide/vue'
defineProps<{ userName: string; csrf: string }>()
const links = [
  { href: '/sensors', text: 'Capteurs', icon: Cpu },
  { href: '/scenarios', text: 'Scénarios', icon: Workflow },
  { href: '/plugins', text: 'Plugins', icon: Blocks },
]
</script>

<template>
  <header class="border-b border-black/10 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-8 gap-y-4 px-5 py-5 sm:px-8">
      <Link href="/" class="flex items-center gap-2 text-xl font-extrabold tracking-tight">
        <span class="rounded-xl bg-teal-900 p-2 text-lime-200"><House :size="21" /></span>LaraHome
      </Link>
      <nav class="order-last flex w-full flex-wrap gap-5 text-sm font-semibold sm:order-none sm:w-auto">
        <Link v-for="link in links.filter(l => l.href !== '/plugins' || $page.props.admin)" :key="link.href" :href="link.href" class="flex items-center gap-2 hover:underline">
          <component :is="link.icon" :size="17" />{{ link.text }}
        </Link>
        <details class="relative"><summary class="cursor-pointer">Plus</summary>
          <div class="absolute right-0 z-50 mt-3 grid gap-3 rounded-xl bg-white p-5 shadow-lg">
            <Link href="/commands">Commandes</Link><Link href="/message">Messages</Link><Link href="/spotify/config">Spotify</Link>
            <Link v-if="$page.props.accountId" :href="'/user/edit/' + $page.props.accountId">Mon compte</Link>
            <template v-if="$page.props.admin"><Link href="/user">Utilisateurs</Link><Link href="/role">Rôles</Link><Link href="/permission">Permissions</Link></template>
          </div>
        </details>
      </nav>
      <div class="ml-auto flex items-center gap-3">
        <span class="max-w-36 truncate text-sm font-bold">{{ userName }}</span>
        <form action="/logout" method="post">
          <input type="hidden" name="_token" :value="csrf">
          <button aria-label="Déconnexion" class="rounded-lg p-2 hover:bg-stone-100"><LogOut :size="18" /></button>
        </form>
      </div>
    </div>
  </header>
</template>
