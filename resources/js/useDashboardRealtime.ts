import type Echo from 'laravel-echo'
import { connectReverb } from './reverb'
import { computed, onMounted, onUnmounted, ref, watch, type Ref } from 'vue'
import { router } from '@inertiajs/vue3'
import type { Effect, Named } from './dashboard'

type Event = { type: 'refresh' } | { type: 'simulation'; effects: Effect[] }

export function useDashboardRealtime(
  props: { accountId?: number; preview: boolean; board: Named; reverbKey?: string | null; csrf: string },
  editing: Ref<boolean>, simulate: (effects: Effect[]) => void,
) {
  const labels = { disabled: '', connecting: 'Temps réel · connexion…', retrying: 'Temps réel · reconnexion…', subscribed: 'En direct' }
  const live = ref<keyof typeof labels>('disabled')
  const online = ref(navigator.onLine)
  const sessionFailed = ref(false)
  const reconnect = ref(0)
  const status = computed(() => !online.value ? 'Hors ligne'
    : sessionFailed.value ? 'Session à vérifier · nouvelle tentative…' : labels[live.value])
  const delays = [1000, 2000, 5000, 10000, 30000]
  const delay = (attempt: number) => delays[Math.min(attempt, delays.length - 1)]
  let sessionAttempt = 0
  let socketAttempt = 0
  let retry: ReturnType<typeof setTimeout> | undefined
  const syncing = ref(false)
  let pending: Promise<boolean> | undefined
  let cancel: (() => void) | undefined
  let needsSync = document.hidden || !online.value
  let disposed = false

  function suspend() {
    needsSync = true
    online.value = navigator.onLine
    clearTimeout(retry)
    cancel?.()
  }

  function resume() {
    if (disposed || document.hidden || !navigator.onLine) return Promise.resolve(false)
    if (pending) return pending
    if (!needsSync) return Promise.resolve(true)
    clearTimeout(retry)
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
          sessionFailed.value = !success
          if (success) {
            sessionAttempt = 0
          } else if (!disposed && !document.hidden && navigator.onLine) {
            retry = setTimeout(() => void resume(), delay(sessionAttempt++))
          }
          resolve(success)
        },
      })
    })
    return pending
  }

  function wake() {
    needsSync = true
    online.value = navigator.onLine
    if (live.value === 'retrying' || live.value === 'connecting') reconnect.value++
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
    clearTimeout(retry)
    cancel?.()
    document.removeEventListener('visibilitychange', visibility)
    window.removeEventListener('pageshow', restored)
    window.removeEventListener('online', wake)
    window.removeEventListener('offline', suspend)
  })

  let socket: Echo<'reverb'> | undefined
  watch([() => props.board.id, () => props.reverbKey, () => props.csrf, online, reconnect] as const,
    ([id, key, csrf, connected], _, cleanup) => {
      live.value = 'disabled'
      if (!key || !connected) return
      live.value = 'connecting'
      const echo = connectReverb(key, csrf)
      socket = echo
      let closed = false
      let socketRetry: ReturnType<typeof setTimeout> | undefined
      function retrySocket() {
        if (closed) return
        live.value = 'retrying'
        clearTimeout(socketRetry)
        if (!document.hidden && navigator.onLine) {
          socketRetry = setTimeout(() => {
            if (!closed && !document.hidden && navigator.onLine) reconnect.value++
          }, delay(socketAttempt++))
        }
      }
      function checkSubscription() {
        clearTimeout(socketRetry)
        socketRetry = setTimeout(retrySocket, 10000)
      }
      checkSubscription()
      let timer: ReturnType<typeof setTimeout> | undefined
      let refreshPending = false
      function refresh() {
        refreshPending = true
        if (timer || editing.value || document.hidden || needsSync) return
        timer = setTimeout(() => {
          timer = undefined
          if (editing.value || document.hidden || needsSync) return
          refreshPending = false
          router.reload({ only: ['widgets', 'scenes'] })
        }, 200)
      }
      const stop = watch(editing, active => { if (!active && refreshPending) refresh() })
      echo.connector.pusher.connection.bind('state_change', ({ current }: { current: string }) => {
        if (closed) return
        live.value = 'retrying'
        // Give Echo time to reconnect by itself before replacing a stalled client.
        if (current === 'failed' || current === 'disconnected') retrySocket()
        else if (current === 'connected' || current === 'connecting' || current === 'unavailable') checkSubscription()
      })
      echo.private('dashboard.' + id)
        .listen('.dashboard.changed', (event: Event) => {
          if (event.type === 'refresh') refresh()
          else if (event.type === 'simulation') simulate(event.effects)
        })
        .subscribed(() => {
          if (closed) return
          clearTimeout(socketRetry)
          socketAttempt = 0
          live.value = 'subscribed'
          refresh()
        })
        .error(retrySocket)
      cleanup(() => {
        closed = true
        clearTimeout(socketRetry)
        stop()
        clearTimeout(timer)
        echo.connector.pusher.connection.unbind('state_change')
        echo.disconnect()
        socket = undefined
      })
    }, { immediate: true })
  return { status, syncing, resume, wake, socketId: () => socket?.socketId() ?? '' }
}
