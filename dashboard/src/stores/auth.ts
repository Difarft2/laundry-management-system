import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { dashboardRoleFromRoles, roleLabel } from '@/constants/roles'
import { authApi } from '@/services/auth'
import { clearToken, getToken, setToken } from '@/services/token'
import { http } from '@/services/http'
import { useDashboardStore } from '@/stores/dashboard'
import type { AuthUser, UpdatePasswordPayload, UpdateProfilePayload } from '@/types/auth'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(getToken())
  const user = ref<AuthUser | null>(null)
  const initialized = ref(false)
  const loggingIn = ref(false)

  // Mencegah beberapa request pemeriksaan sesi berjalan bersamaan.
  let ensureLoadedPromise: Promise<void> | null = null

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const permissions = computed(() => user.value?.permissions ?? [])
  const role = computed(() => (user.value ? dashboardRoleFromRoles(user.value.roles) : null))
  const roleName = computed(() => (role.value ? roleLabel(role.value) : 'Pengguna'))

  const hasPermission = (permission: string): boolean => {
    if (permission.includes('|')) {
      return permission.split('|').some((p) => permissions.value.includes(p.trim()))
    }

    return permissions.value.includes(permission)
  }

  const hasRole = (expected: string): boolean => user.value?.roles.includes(expected) ?? false

  const api = {
    get: <T = unknown>(url: string) => http.get<T>(url),
    put: <T = unknown>(url: string, data?: unknown) => http.put<T>(url, data),
    post: <T = unknown>(url: string, data?: unknown) => http.post<T>(url, data),
    delete: <T = unknown>(url: string) => http.delete<T>(url),
  }

  /**
   * Mengikat cache dashboard berdasarkan ID akun.
   * Penggantian akun akan membuang konteks dashboard akun sebelumnya.
   */
  const bindAccountStores = (): void => {
    const key = user.value ? String(user.value.id) : null
    useDashboardStore().beginAccount(key)
  }

  /**
   * Menerapkan sesi setelah login berhasil.
   */
  const applySession = (accessToken: string, remember: boolean, nextUser: AuthUser): void => {
    setToken(accessToken, remember)
    token.value = accessToken
    user.value = nextUser
    initialized.value = true
    bindAccountStores()
  }

  /**
   * Menghapus sesi lokal sekaligus token dari penyimpanan.
   */
  const clearSession = (): void => {
    clearToken()
    token.value = null
    user.value = null
    initialized.value = false
    bindAccountStores()
  }

  /**
   * Mengganti konteks akun berdasarkan token baru dari tab lain.
   *
   * PENTING:
   * Fungsi ini tidak menghapus atau menulis ulang token di storage.
   * Token baru sudah dikelola oleh tab yang melakukan login.
   */
  const switchSessionToken = (nextToken: string): void => {
    if (!nextToken || token.value === nextToken) return

    token.value = nextToken
    user.value = null
    initialized.value = false
    bindAccountStores()
  }

  async function login(email: string, password: string, remember: boolean) {
    loggingIn.value = true

    try {
      const response = await authApi.login({ email, password })

      // Bersihkan konteks akun sebelumnya.
      clearSession()

      setToken(response.data.access_token, remember)
      token.value = response.data.access_token

      // Ambil role dan permission terbaru dari backend.
      let nextUser = response.data.user

      try {
        nextUser = await authApi.me()
      } catch {
        // Gunakan profil dari response login sebagai fallback.
      }

      applySession(response.data.access_token, remember, nextUser)

      return response
    } finally {
      loggingIn.value = false
    }
  }

  /**
   * Memuat profil pengguna satu kali untuk setiap sesi.
   * Request bersamaan akan menunggu Promise yang sama.
   *
   * Jika token berubah ketika request berjalan, pemeriksaan
   * akan diulang menggunakan token terbaru.
   */
  async function ensureLoaded(): Promise<void> {
    if (initialized.value) return

    if (ensureLoadedPromise) {
      return ensureLoadedPromise
    }

    const pending = (async () => {
      while (!initialized.value) {
        const tokenAtStart = token.value

        if (!tokenAtStart) {
          user.value = null
          bindAccountStores()
          initialized.value = true
          return
        }

        try {
          const nextUser = await authApi.me()

          // Sesi berubah selama request berlangsung.
          // Jangan gunakan response dari sesi sebelumnya.
          if (token.value !== tokenAtStart) {
            continue
          }

          user.value = nextUser
          bindAccountStores()
          initialized.value = true
          return
        } catch {
          // Jika token berubah, coba muat sesi yang terbaru.
          if (token.value !== tokenAtStart) {
            continue
          }

          clearSession()
          initialized.value = true
          return
        }
      }
    })()

    ensureLoadedPromise = pending

    try {
      await pending
    } finally {
      if (ensureLoadedPromise === pending) {
        ensureLoadedPromise = null
      }
    }
  }

  async function refreshUser(): Promise<AuthUser | null> {
    if (!token.value) return null

    const tokenAtStart = token.value
    const nextUser = await authApi.me()

    if (token.value !== tokenAtStart) {
      return user.value
    }

    const previousId = user.value?.id

    user.value = nextUser

    if (previousId !== nextUser.id) {
      bindAccountStores()
    }

    return user.value
  }

  async function logout(): Promise<void> {
    const currentToken = token.value

    // Bersihkan sesi lokal terlebih dahulu.
    clearSession()
    initialized.value = true

    // Pencabutan token di server berjalan tanpa menahan UI.
    if (currentToken) {
      void authApi.logout(currentToken).catch((error) => {
        console.warn('Backend logout request failed:', error)
      })
    }
  }

  async function updateProfile(payload: UpdateProfilePayload) {
    const response = await authApi.updateProfile(payload)

    user.value = response.data.user

    return response
  }

  async function updatePassword(payload: UpdatePasswordPayload) {
    const response = await authApi.updatePassword(payload)

    // Backend mencabut seluruh token setelah password berubah.
    clearSession()
    initialized.value = true

    return response
  }

  return {
    token,
    user,
    initialized,
    loggingIn,
    isAuthenticated,
    permissions,
    role,
    roleName,
    hasPermission,
    hasRole,
    api,
    login,
    ensureLoaded,
    refreshUser,
    logout,
    updateProfile,
    updatePassword,
    clearSession,
    switchSessionToken,
  }
})
