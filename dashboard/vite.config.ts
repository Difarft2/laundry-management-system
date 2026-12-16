import { readFileSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueJsx from '@vitejs/plugin-vue-jsx'
import vueDevTools from 'vite-plugin-vue-devtools'

const packageJson = JSON.parse(
  readFileSync(new URL('./package.json', import.meta.url), 'utf8'),
) as { version: string }

// https://vite.dev/config/
export default defineConfig({
  define: {
    __APP_BUILD_VERSION__: JSON.stringify(packageJson.version),
  },
  plugins: [
    vue(),
    vueJsx(),
    vueDevTools(),
    // PWA sementara dinonaktifkan (v1.2.0).
    // Registrasi service worker, Workbox runtime caching, dan Web App Manifest
    // dihilangkan karena mengganggu alur autentikasi/sesi di production.
    // Untuk mengaktifkan kembali: pulihkan import { VitePWA } dari
    // 'vite-plugin-pwa' dan tambahkan blok VitePWA({...}) di array plugins ini
    // (lihat riwayat git file ini untuk konfigurasi lengkapnya).
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  build: {
    rollupOptions: {
      external: ['workbox-window'],
    },
  },
})