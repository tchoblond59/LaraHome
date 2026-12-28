import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { ref, watch, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import type { Effect, Named } from './dashboard'

type Event = { type: 'refresh' } | { type: 'simulation'; effects: Effect[] }

export function useDashboardRealtime(
  props: { board: Named; reverbKey?: string | null; csrf: string },
  editing: Ref<boolean>, simulate: (effects: Effect[]) => void,
) {
  const status = ref('')
  let socket: Echo<'reverb'> | undefined
  watch(() => [props.board.id, props.reverbKey, props.csrf] as const, ([id, key, csrf], _, cleanup) => {
    status.value = ''
    if (!key) return
    status.value = 'Connexion…'
    const echo = new Echo({
      broadcaster: 'reverb', key, Pusher, withoutInterceptors: true,
      wsHost: location.hostname, wsPort: Number(location.port || 80),
      wssPort: Number(location.port || 443), forceTLS: location.protocol === 'https:',
      enabledTransports: ['ws', 'wss'], disableStats: true,
      csrfToken: csrf, auth: { headers: { Accept: 'application/json' } },
    })
    socket = echo
    let timer: ReturnType<typeof setTimeout> | undefined
    let pending = false
    function refresh() {
      pending = true
      if (timer || editing.value) return
      timer = setTimeout(() => {
        timer = undefined
        if (editing.value) return
        pending = false
        router.reload({ only: ['widgets', 'scenes'] })
      }, 200)
    }
    const stop = watch(editing, active => { if (!active && pending) refresh() })
    echo.connector.pusher.connection.bind('state_change', ({ current }: { current: string }) => {
      status.value = ['connecting', 'connected'].includes(current) ? 'Connexion…' : 'Hors ligne'
    })
    echo.private('dashboard.' + id)
      .listen('.dashboard.changed', (event: Event) => {
        if (event.type === 'refresh') refresh()
        else if (event.type === 'simulation') simulate(event.effects)
      })
      .subscribed(() => { status.value = 'En direct'; refresh() })
      .error(() => { status.value = 'Hors ligne' })
    cleanup(() => {
      stop()
      clearTimeout(timer)
      echo.connector.pusher.connection.unbind('state_change')
      echo.disconnect()
      socket = undefined
    })
  }, { immediate: true })
  return { status, socketId: () => socket?.socketId() ?? '' }
}
