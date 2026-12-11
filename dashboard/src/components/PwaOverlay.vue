<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const isOnline = ref(navigator.onLine)
const needsUpdate = ref(false)
const swRegistration = ref<ServiceWorkerRegistration | null>(null)

// Online/Offline status
const updateOnlineStatus = () => {
  isOnline.value = navigator.onLine
}

// Register Service Worker
const registerSW = async () => {
  if ('serviceWorker' in navigator) {
    try {
      const swUrl = `${import.meta.env.BASE_URL}sw.js`
      const registration = await navigator.serviceWorker.register(swUrl)
      swRegistration.value = registration

      // Check for updates
      registration.addEventListener('updatefound', () => {
        const installingWorker = registration.installing
        if (installingWorker) {
          installingWorker.addEventListener('statechange', () => {
            if (installingWorker.state === 'installed') {
              if (navigator.serviceWorker.controller) {
                // New content is available
                needsUpdate.value = true
              }
            }
          })
        }
      })
    } catch (error) {
      console.error('SW registration failed:', error)
    }
  }
}

// Apply update
const applyUpdate = () => {
  if (swRegistration.value && swRegistration.value.waiting) {
    swRegistration.value.waiting.postMessage({ type: 'SKIP_WAITING' })
    needsUpdate.value = false
    // Reload after a short delay
    setTimeout(() => {
      window.location.reload()
    }, 500)
  }
}

onMounted(() => {
  window.addEventListener('online', updateOnlineStatus)
  window.addEventListener('offline', updateOnlineStatus)
  // Only register SW in production to avoid DOMException "The operation is insecure" in development
  if (!import.meta.env.DEV) {
    registerSW()
  }
})

onUnmounted(() => {
  window.removeEventListener('online', updateOnlineStatus)
  window.removeEventListener('offline', updateOnlineStatus)
})
</script>

<template>
  <div>
    <!-- Connection Status Banner -->
    <div v-if="!isOnline" class="fixed top-0 left-0 w-full bg-red-600 text-white p-2 text-center z-50">
      Koneksi terputus. Aksi transaksi diblokir.
    </div>

    <!-- PWA Update Prompt -->
    <div v-if="needsUpdate" class="fixed bottom-4 right-4 bg-white p-4 shadow-lg border rounded z-50">
      <p class="text-sm font-medium">Versi baru tersedia!</p>
      <div class="mt-2 flex gap-2">
        <button @click="applyUpdate" class="px-3 py-1 text-sm bg-blue-500 text-white rounded">
          Update Sekarang
        </button>
        <button @click="needsUpdate = false" class="px-3 py-1 text-sm bg-gray-300 rounded">
          Nanti
        </button>
      </div>
    </div>
  </div>
</template>