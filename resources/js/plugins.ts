import { defineAsyncComponent, h, type Component, type DefineComponent } from 'vue'
import plugins from './plugins.generated'
import type { Plugin } from './sdk'

const widgets = new Map<string, Component>()
const pages = new Map<string, Plugin['pages'][string]>()
const providers = new Map<string, Plugin>()
const unavailable = () => h('p', { role: 'status' }, 'Widget indisponible')

for (const [id, plugin] of plugins) {
  if (plugin.id !== id || providers.has(id)) throw new Error('Invalid plugin registration: ' + id)
  providers.set(id, plugin)
  for (const [name, loader] of Object.entries(plugin.widgets)) {
    widgets.set(id + '::' + name, defineAsyncComponent({
      loader: async () => (await loader()).default, errorComponent: unavailable,
    }))
  }
  for (const [name, loader] of Object.entries(plugin.pages)) pages.set(id + '::' + name, loader)
}
export function provider(id?: string) { return providers.get(id ?? '') }
export function widget(id?: string, component?: string) {
  return widgets.get(id + '::' + component) ?? unavailable
}
export async function pluginPage(name: string) {
  const load = pages.get(name)
  if (!load) throw new Error('Unknown plugin page: ' + name)
  return (await load()).default as DefineComponent
}
