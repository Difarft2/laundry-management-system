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

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const permissions = computed(() => user.value?.permissions ?? [])
  const role = computed(() => (user.value ? dashboardRoleFromRoles(user.value.roles) : null))
  const roleName = computed(() => (role.value ? roleLabel(role.value) : 'Pengguna'))

  const hasPermission = (permission: string): boolean => {
    // Handle OR permissions (pipe-separated): "permA|permB" matches if user has ANY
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
   * Identitas akun menjadi kunci cache. Memanggil ini dengan akun berbeda
   * membuang seluruh data dashboard V1 yang relevan.
   */
  const bindAccountStores = (): void => {
    const key = user.value ? String(user.value.id) : null
    useDashboardStore().beginAccount(key)
  }

  const applySession = (accessToken: string, remember: boolean, nextUser: AuthUser) => {
    setToken(accessToken, remember)
    token.value = accessToken
    user.value = nextUser
    initialized.value = true
    bindAccountStores()
  }

  const clearSession = () => {
    clearToken()
    token.value = null
    user.value = null
    initialized.value = false
    bindAccountStores()
  }

  async function login(email: string, password: string, remember: boolean) {
    loggingIn.value = true

    try {
      const response = await authApi.login({ email, password })

      // Buang konteks lama sebelum token baru dipasang.
      clearSession()
      setToken(response.data.access_token, remember)
      token.value = response.data.access_token

      // Role dan permission selalu diambil ulang dari backend setelah login.
      let nextUser = response.data.user
      try {
        nextUser = await authApi.me()
      } catch {
        // Token hasil login tetap valid; profil dari response dipakai sebagai fallback.
      }

      applySession(response.data.access_token, remember, nextUser)
      return response
    } finally {
      loggingIn.value = false
    }
  }

  /**
   * Memuat profil hanya sekali per sesi. Dipanggil oleh router guard.
   */
  async function ensureLoaded(): Promise<void> {
    if (initialized.value) return

    initialized.value = true

    if (!token.value) {
      bindAccountStores()
      return
    }

    const tokenAtStart = token.value

    try {
      const nextUser = await authApi.me()
      // Jangan terapkan response lama bila sesi sudah berganti selama request.
      if (token.value !== tokenAtStart) return
      user.value = nextUser
      bindAccountStores()
    } catch {
      clearSession()
      initialized.value = true
    }
  }

  async function refreshUser(): Promise<AuthUser | null> {
    if (!token.value) return null
    const tokenAtStart = token.value
    const nextUser = await authApi.me()
    if (token.value !== tokenAtStart) return user.value

    const previousId = user.value?.id
    user.value = nextUser
    if (previousId !== nextUser.id) bindAccountStores()
    return user.value
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } catch {
      // Token bisa saja sudah tidak valid; sesi lokal tetap dibersihkan.
    } finally {
      clearSession()
      initialized.value = true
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
  }
})
