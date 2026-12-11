import type { Pinia } from 'pinia'
import type { Router } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { beginSessionRedirect, endSessionRedirect, onSessionEvent } from './session-events'
import { getToken, TOKEN_KEY } from './token'

let started = false

/**
 * Satu tempat untuk menangani 401, logout, dan perpindahan akun lintas tab.
 * Semua reset dan navigasi memakai router (tanpa hard reload).
 */
export const startSessionController = (pinia: Pinia, router: Router): void => {
  if (started) return
  started = true

  const resetAndRedirect = (event: 'expired' | 'signed-out' | 'switched'): void => {
    const auth = useAuthStore(pinia)
    auth.clearSession()
    auth.initialized = true

    if (!beginSessionRedirect()) return
    const current = router.currentRoute.value
    if (current.name === 'Signin') {
      // Guard router bisa lebih dulu sampai ke Signin. Pastikan penanda expired
      // tetap terbawa agar halaman login menampilkan pesan yang tepat.
      if (event === 'expired' && current.query.expired !== '1') {
        void router
          .replace({ name: 'Signin', query: { ...current.query, expired: '1' } })
          .catch(() => undefined)
          .finally(endSessionRedirect)
      } else {
        endSessionRedirect()
      }
      return
    }

    const target =
      event === 'expired'
        ? { name: 'Signin', query: { expired: '1', redirect: current.fullPath } }
        : { name: 'Signin' }

    void router.replace(target).catch(() => undefined).finally(endSessionRedirect)
  }

  onSessionEvent((event) => {
    if (event === 'access-denied') return
    resetAndRedirect(event)
  })

  window.addEventListener('storage', (event) => {
    const auth = useAuthStore(pinia)

    // `localStorage.clear()` / `sessionStorage.clear()` mengirim event dengan
    // key null. Jangan langsung menganggap itu logout bila token masih ada.
    if (event.key === null) {
      if (!getToken() && (auth.token || auth.isAuthenticated)) {
        resetAndRedirect('signed-out')
      }
      return
    }

    if (event.key !== TOKEN_KEY) return

    // Gunakan nilai token terkini, bukan event lama, karena penulisan token
    // baru bisa memicu lebih dari satu event storage berturut-turut.
    const currentToken = getToken()

    if (!currentToken) {
      if (auth.token || auth.isAuthenticated) resetAndRedirect('signed-out')
      return
    }

    if (currentToken === auth.token) return

    // Akun berganti di tab lain: buang konteks lama (jika ada), lalu ambil
    // profil/permission baru. Tab yang belum login cukup memuat token baru.
    if (auth.token) auth.clearSession()
    auth.initialized = false
    void auth
      .ensureLoaded()
      .then(() => {
        if (auth.isAuthenticated && router.currentRoute.value.name === 'Signin') {
          void router.replace('/')
        }
      })
      .catch(() => undefined)
  })
}
