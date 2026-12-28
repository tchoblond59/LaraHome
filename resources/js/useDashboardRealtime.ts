import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { onMounted, onUnmounted, ref, watch, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import type { Effect, Named } from './dashboard'

type Event = { type: 'refresh' } | { type: 'simulation'; effects: Effect[] }

export function useDashboardRealtime(
  props: { accountId?: number; preview: boolean; board: Named; reverbKey?: string | null; csrf: string },
  editing: Ref<boolean>, simulate: (effects: Effect[]) => void,
) {
  const status = ref('')
  const suspended = ref(document.hidden || !navigator.onLine)
  const syncing = ref(false)
  let pending: Promise<boolean> | undefined
  let cancel: (() => void) | undefined
  let needsSync = suspended.value
  let disposed = false

  function suspend() {
    needsSync = true
    suspended.value = true
    cancel?.()
  }

  function resume() {
    if (disposed || document.hidden || !navigator.onLine) return Promise.resolve(false)
    if (pending) return pending
    if (!needsSync) return Promise.resolve(true)
    syncing.value = true
    const board = props.board.id
    const account = props.accountId
    const preview = props.preview
    pending = new Promise<boolean>(resolve => {
      let success = false
      const timer = setTimeout(() => cancel?.(), 10000)
      router.reload({
        only: ['csrf', 'reverbKey', 'widgets', 'scenes', 'preview', 'accountId'],
        onCancelToken: token => { cancel = () => token.cancel() },
        onNetworkError: () => false,
        onSuccess: page => {
          if (!disposed && page.component === 'Dashboard' && (page.props.accountId !== account || page.props.preview !== preview)) {
            window.location.reload()
            return
          }
          success = !disposed && page.component === 'Dashboard' && board === props.board.id
            && typeof page.props.csrf === 'string' && !document.hidden && navigator.onLine
        },
        onFinish: () => {
          clearTimeout(timer)
          cancel = undefined
          pending = undefined
          syncing.value = false
          needsSync = !success
          suspended.value = !success
          resolve(success)
        },
      })
    })
    return pending
  }

  function wake() {
    needsSync = true
    suspended.value = true
    void resume()
  }
  function visibility() { if (document.hidden) suspend(); else wake() }
  function restored(event: PageTransitionEvent) { if (event.persisted) wake() }
  onMounted(() => {
    document.addEventListener('visibilitychange', visibility)
    window.addEventListener('pageshow', restored)
    window.addEventListener('online', wake)
    window.addEventListener('offline', suspend)
  })
  onUnmounted(() => {
    disposed = true
    cancel?.()
    document.removeEventListener('visibilitychange', visibility)
    window.removeEventListener('pageshow', restored)
    window.removeEventListener('online', wake)
    window.removeEventListener('offline', suspend)
  })

  let socket: Echo<'reverb'> | undefined
  watch(() => [props.board.id, props.reverbKey, props.csrf, suspended.value] as const, ([id, key, csrf, paused], _, cleanup) => {
    status.value = ''
    if (paused) {
      status.value = 'Hors ligne'
      return
    }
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
  return { status, syncing, resume, wake, socketId: () => socket?.socketId() ?? '' }
}
