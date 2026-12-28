<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3'
import Workspace from '../Components/Workspace.vue'
const modes = {
  login: ['Connexion', '/login', 'Se connecter'],
  register: ['Nouveau compte', '/register', 'Créer le compte'],
  email: ['Mot de passe oublié', '/password/email', 'Envoyer le lien'],
  reset: ['Nouveau mot de passe', '/password/reset', 'Enregistrer'],
}
defineProps<{ mode: keyof typeof modes; token?: string; email?: string }>()
</script>
<template>
  <Workspace :title="modes[mode][0]">
    <Form :action="modes[mode][1]" method="post" class="panel max-w-md" v-slot="{ processing }" :reset-on-error="true">
      <input v-if="token" type="hidden" name="token" :value="token">
      <label v-if="mode === 'register'">Nom<input required name="name" autocomplete="name"></label>
      <label>Adresse e-mail<input required type="email" name="email" :value="email" autocomplete="username"></label>
      <label v-if="mode !== 'email'">Mot de passe<input required type="password" name="password" :autocomplete="mode === 'login' ? 'current-password' : 'new-password'"></label>
      <label v-if="mode === 'reset' || mode === 'register'">Confirmer le mot de passe<input required type="password" name="password_confirmation" autocomplete="new-password"></label>
      <div v-if="mode === 'login'" class="actions"><input id="remember" type="checkbox" name="remember"><label for="remember">Rester connecté</label></div>
      <button :disabled="processing">{{ modes[mode][2] }}</button>
      <Link v-if="mode === 'login'" href="/password/reset">Mot de passe oublié ?</Link>
      <Link v-else href="/login">Connexion</Link>
    </Form>
  </Workspace>
</template>
