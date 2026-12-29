import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

export function connectReverb(key: string, csrf: string) {
  return new Echo({
    broadcaster: 'reverb', key, Pusher, withoutInterceptors: true,
    wsHost: location.hostname, wsPort: Number(location.port || 80),
    wssPort: Number(location.port || 443), forceTLS: location.protocol === 'https:',
    enabledTransports: ['ws', 'wss'], disableStats: true,
    csrfToken: csrf, auth: { headers: { Accept: 'application/json' } },
  })
}
