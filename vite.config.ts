import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwind from '@tailwindcss/vite'

export default defineConfig({
  plugins: [laravel({ input: ['resources/js/main.ts'], refresh: true }), vue(), tailwind()],
})
