import { computed, inject, provide, type Component, type InjectionKey } from 'vue'
import type { Change, Widget } from '../dashboard'

export type { Change, Named, Widget } from '../dashboard'
export { default as ActivationSwitch } from '../Components/ActivationSwitch.vue'
export { default as SettingsLayout } from '../Components/SettingsLayout.vue'
export { default as WidgetFrame } from '../Components/WidgetFrame.vue'

type Loader = () => Promise<{ default: Component }>
export interface Plugin {
  id: string
  widgets: Record<string, Loader>
  pages: Record<string, Loader>
  title?: (item: Widget) => string
  frameClass?: (item: Widget) => string
}
export function definePlugin(plugin: Plugin) { return plugin }

interface Context {
  item: Widget
  busy: boolean
  preview: boolean
  send: (change: Change) => void
}
const key: InjectionKey<Context> = Symbol('LaraHome widget')
export function provideWidget(context: Context) { provide(key, context) }
function context() {
  const value = inject(key)
  if (!value) throw new Error('Missing LaraHome widget context')
  return value
}
export function useDevice() {
  const ctx = context()
  return computed(() => ctx.item)
}
export function useDeviceState<T = Widget['state']>() {
  const item = useDevice()
  return computed(() => item.value.state as T)
}
export function usePreview() {
  const ctx = context()
  return computed(() => ctx.preview)
}
export function useDeviceAction() {
  const ctx = context()
  const busy = computed(() => ctx.busy)
  function can(action: string) {
    return !busy.value && !!ctx.item.actions?.some(command => command.id === action)
  }
  function execute(action: string, parameters: Record<string, unknown> = {}) {
    if (can(action)) ctx.send({ ...parameters, action })
  }
  return { busy, can, execute }
}
