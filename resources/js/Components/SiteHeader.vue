<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { Blocks, ChevronDown, Cpu, House, KeyRound, LogOut, MessagesSquare, Music2, ShieldCheck, UserRound, Users, Workflow, Zap } from '@lucide/vue'
import { onMounted, onUnmounted, ref, useId } from 'vue'

defineProps<{ userName: string; csrf: string }>()
const page = usePage()
const links = [
  { href: '/sensors', text: 'Capteurs', icon: Cpu },
  { href: '/scenarios', text: 'Scénarios', icon: Workflow },
  { href: '/message', text: 'Messages', icon: MessagesSquare },
]
const tools = [
  { href: '/commands', text: 'Commandes', icon: Zap },
  { href: '/spotify/config', text: 'Spotify', icon: Music2 },
]
const admin = [
  { href: '/plugins', text: 'Plugins', icon: Blocks },
  { href: '/user', text: 'Utilisateurs', icon: Users },
  { href: '/role', text: 'Rôles', icon: ShieldCheck },
  { href: '/permission', text: 'Permissions', icon: KeyRound },
]
const moreId = useId()
const accountId = useId()
const opened = ref('')
function current(href: string) {
  return page.url.split(/[?#]/)[0] === href ? 'page' : undefined
}

function position(event: Event) {
  const panel = event.currentTarget as HTMLElement
  const trigger = panel.previousElementSibling!
  const rect = trigger.getBoundingClientRect()
  panel.style.top = rect.bottom + 8 + 'px'
  panel.style.right = Math.max(12, document.documentElement.clientWidth - rect.right) + 'px'
}

function toggle(event: Event) {
  const panel = event.currentTarget as HTMLElement
  if (panel.matches(':popover-open')) opened.value = panel.id
  else if (opened.value === panel.id) opened.value = ''
}

function close() {
  if (opened.value) document.getElementById(opened.value)?.hidePopover()
}
onMounted(() => {
  window.addEventListener('resize', close)
  window.addEventListener('scroll', close)
})
onUnmounted(() => {
  window.removeEventListener('resize', close)
  window.removeEventListener('scroll', close)
})
</script>

<template>
  <header class="site-header">
    <div class="bar">
      <Link href="/" class="brand" aria-label="LaraHome">
        <span><House :size="21" aria-hidden="true" /></span>LaraHome
      </Link>
      <nav aria-label="Navigation principale">
        <Link v-for="item in links" :key="item.href" :href="item.href" :aria-current="current(item.href)">
          <component :is="item.icon" :size="17" aria-hidden="true" />{{ item.text }}
        </Link>
        <button type="button" :popovertarget="moreId" :aria-controls="moreId" :aria-expanded="opened === moreId">
          Plus <ChevronDown class="arrow" :size="15" aria-hidden="true" />
        </button>
        <div :id="moreId" class="dropdown" popover="auto" @beforetoggle="position" @toggle="toggle" @click="close">
          <Link v-for="item in tools" :key="item.href" :href="item.href" :aria-current="current(item.href)">
            <component :is="item.icon" :size="17" aria-hidden="true" />{{ item.text }}
          </Link>
          <template v-if="$page.props.admin">
            <h2>Administration</h2>
            <Link v-for="item in admin" :key="item.href" :href="item.href" :aria-current="current(item.href)">
              <component :is="item.icon" :size="17" aria-hidden="true" />{{ item.text }}
            </Link>
          </template>
        </div>
      </nav>
      <div class="account">
        <button type="button" :popovertarget="accountId" :aria-controls="accountId" :aria-expanded="opened === accountId">
          <span class="avatar" aria-hidden="true">{{ userName.trim().charAt(0).toUpperCase() }}</span>
          <span class="name">{{ userName }}</span>
          <ChevronDown class="arrow" :size="15" aria-hidden="true" />
        </button>
        <div :id="accountId" class="dropdown" popover="auto" @beforetoggle="position" @toggle="toggle" @click="close">
          <Link v-if="$page.props.accountId" :href="'/user/edit/' + $page.props.accountId">
            <UserRound :size="17" aria-hidden="true" />Mon compte
          </Link>
          <form action="/logout" method="post">
            <input type="hidden" name="_token" :value="csrf">
            <button type="submit"><LogOut :size="17" aria-hidden="true" />Déconnexion</button>
          </form>
        </div>
      </div>
    </div>
  </header>
</template>

<style scoped>
.site-header { border-bottom: 1px solid #163e371a; background: white; font-size: .875rem; font-weight: 700; }
.bar, nav, .site-header :is(a, button) { display: flex; align-items: center; }
.bar { margin: auto; max-width: 72rem; gap: 2rem; padding: 1rem 2rem; }
.site-header :is(a, button) { gap: .5rem; border-radius: .7rem; min-height: 2.75rem; }
.brand { font-size: 1.25rem; font-weight: 800; letter-spacing: -.025em; }
.brand span { padding: .5rem; border-radius: .75rem; background: #134e4a; color: #d8f999; }
nav { gap: .25rem; }
nav :is(a, button), .dropdown :is(a, button) { padding: .6rem .8rem; }
.site-header :is(a:not(.brand), button):hover, button[aria-expanded=true], a[aria-current] { color: #0c584e; background: #eff6f2; }
a[aria-current] { box-shadow: inset 0 -3px #187567; }
button[aria-expanded=true] .arrow { transform: rotate(180deg); }
.account { margin-left: auto; min-width: 0; }
.account > button { padding: .25rem .4rem; max-width: 100%; }
.name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 9rem; }
.avatar { flex: none; display: grid; place-items: center; background: #dcf1e7; color: #11594f; border-radius: 50%; width: 2rem; height: 2rem; }
.dropdown {
  position: fixed; inset: auto; margin: 0; width: min(14rem, 100vw - 1.5rem);
  max-height: calc(100dvh - 9rem); overflow-y: auto; padding: .5rem;
  color: #163e37; background: white; border: 1px solid #163e371c;
  box-shadow: 0 12px 36px #143f3724, 0 2px 6px #143f370a; border-radius: 1rem;
}
.dropdown :is(a, button) { width: 100%; gap: .75rem; }
.dropdown :focus-visible { outline-offset: -3px; }
.dropdown h2 { margin: .4rem .3rem .1rem; padding: .8rem .5rem .3rem; border-top: 1px solid #dfe9e4; color: #58716a; font-size: .68rem; text-transform: uppercase; letter-spacing: .09em; }
.dropdown form { border-top: 1px solid #dfe9e4; margin-top: .3rem; padding-top: .3rem; color: #983b30; }
.dropdown form button:hover { background: #fff1ed; color: #852b21; }
@media (max-width: 60rem) {
  .bar { flex-wrap: wrap; gap: .4rem; padding: .65rem 1rem .4rem; }
  .account { max-width: calc(100% - 9.5rem); }
  nav { order: 3; width: 100%; justify-content: space-between; border-top: 1px solid #163e3712; padding-top: .3rem; }
  nav > :is(a, button) { padding: .35rem .5rem; }
}
@media (max-width: 32rem) {
  nav > a { flex-direction: column; gap: .2rem; }
  nav > :is(a, button) { padding-inline: .25rem; font-size: .78rem; }
  .account > button { gap: .3rem; }
}
</style>
