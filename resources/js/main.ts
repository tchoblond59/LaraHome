import { pluginPage } from './plugins'
import '@fontsource-variable/manrope/index.css'
import '../css/app.css'
import { createApp, h, type DefineComponent } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'

const pages = import.meta.glob<DefineComponent>('./Pages/**/*.vue', { import: 'default' })

createInertiaApp({
  resolve: name => name.includes('::') ? pluginPage(name) : pages['./Pages/' + name + '.vue'](),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).mount(el)
  },
})
