<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { nextTick, ref } from 'vue'
import { ArrowUpRight, LayoutGrid, Plus, Workflow, X } from '@lucide/vue'

import SiteHeader from '../Components/SiteHeader.vue'

defineProps<{
  csrf: string
  userName: string
  dashboards: { id: number; name: string; widgets_count: number; scenario_widgets_count: number }[]
}>()

const form = useForm({ name: '' })

const editing = ref(new URLSearchParams(location.search).has('create'))
const input = ref<HTMLInputElement>()
const trigger = ref<HTMLButtonElement>()
async function toggle() {
  editing.value = !editing.value
  form.resetAndClearErrors()
  await nextTick()
  if (editing.value) input.value?.focus()
  else trigger.value?.focus()
}
function save() {
  form.post('/dashboard/create', { onSuccess: () => { void toggle() } })
}
</script>

<template>
  <Head title="Mes tableaux de bord · LaraHome" />
  <SiteHeader :user-name="userName" :csrf="csrf" />
  <main class="mx-auto max-w-6xl px-5 py-10 sm:px-8 sm:py-16">
    <div class="mb-8 flex flex-wrap items-center justify-between gap-5">
      <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Mes tableaux de bord</h1>
      <button ref="trigger" class="flex items-center gap-2 rounded-full bg-teal-900 px-5 py-3 text-sm font-bold text-white hover:bg-teal-800" :aria-expanded="editing" :disabled="form.processing" @click="toggle">
        <X v-if="editing" :size="18" /><Plus v-else :size="18" />{{ editing ? 'Annuler' : 'Nouveau tableau' }}
      </button>
    </div>
    <form v-if="editing" class="mb-6 rounded-2xl bg-white p-6" @submit.prevent="save">
      <label for="name" class="font-bold">Nom du tableau</label>
      <div class="mt-3 flex flex-wrap gap-3">
        <input id="name" ref="input" v-model="form.name" required maxlength="191" class="min-w-0 grow rounded-lg border border-stone-400 px-4 py-2" placeholder="Par exemple, Rez-de-chaussée">
        <button class="rounded-lg bg-teal-900 px-6 py-3 font-bold text-white" :disabled="form.processing">Créer</button>
      </div>
      <p v-if="form.errors.name" role="alert" class="mt-2 text-red-800">{{ form.errors.name }}</p>
    </form>
    <div class="grid gap-6 md:grid-cols-2">
      <Link v-for="(board, i) in dashboards" :key="board.id" :href="'/dashboard/show/' + board.id"
         class="group overflow-hidden rounded-3xl border border-black/5 bg-white transition-shadow hover:shadow-md">
        <div class="relative" :class="i % 2 ? 'bg-[#f5dfc4] text-[#894429]' : 'bg-[#cde7db] text-[#246254]'">
          <svg aria-hidden="true" viewBox="0 0 500 164" class="w-full" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">
            <circle :cx="i % 2 ? 318 : 155" cy="68" r="37" fill="#fff6ca" stroke="none"/>
            <path d="M0 130Q80 66 192 130T500 99V164H0Z" fill="currentColor" opacity=".12" stroke="none"/>
            <g :transform="i % 2 ? 'translate(500 0) scale(-1 1)' : ''">
              <path d="M102 143H396M175 143V86L238 36L301 86V143M163 95L238 35L313 95M287 76H340L375 106H301M364 106V143M225 143V107H251V143M195 98H212V118H195ZM265 98H282V118H265ZM324 116H343V132H324ZM135 143V107M135 129C96 129 125 67 135 67S174 129 135 129Z" />
            </g>
          </svg>
          <ArrowUpRight class="absolute top-4 right-4 rounded-full bg-white/80 p-2 group-hover:bg-white" :size="38" />
        </div>
        <div class="p-6">
          <h2 class="text-2xl font-extrabold wrap-anywhere">{{ board.name }}</h2>
          <div class="mt-3 flex flex-wrap gap-5 text-sm font-medium text-stone-600">
            <span class="flex items-center gap-2"><LayoutGrid :size="16" />{{ board.widgets_count }} widget{{ board.widgets_count > 1 ? 's' : '' }}</span>
            <span class="flex items-center gap-2"><Workflow :size="16" />{{ board.scenario_widgets_count }} scénario{{ board.scenario_widgets_count > 1 ? 's' : '' }}</span>
          </div>
        </div>
      </Link>
    </div>
    <p v-if="!dashboards.length && !editing">Crée ton premier tableau pour y regrouper tes widgets et scénarios.</p>
  </main>
</template>
