import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwind from '@tailwindcss/vite'

export default defineConfig({
  resolve: { alias: { '@larahome/sdk': fileURLToPath(new URL('./resources/js/sdk/index.ts', import.meta.url)) }, dedupe: ['vue', '@inertiajs/vue3'] },
  plugins: [laravel({ input: ['resources/js/main.ts'], refresh: true }), vue(), tailwind()],
})
