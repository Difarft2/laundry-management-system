import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { normalizeApiError, type ApiError } from '@/services/http'
import { settingsApi } from '@/services/settings'
import { DEFAULT_APP_SETTING, type AppSetting, type UpdateSettingPayload } from '@/types/settings'

export const useSettingsStore = defineStore('settings', () => {
  const current = ref<AppSetting>({ ...DEFAULT_APP_SETTING })
  const loading = ref(false)
  const saving = ref(false)
  const error = ref<string | null>(null)

  const hasLoaded = ref(false)
  let loadPromise: Promise<void> | null = null
  let requestVersion = 0

  const loaded = computed(() => hasLoaded.value)

  const namaApp = computed(() => current.value.nama_app || DEFAULT_APP_SETTING.nama_app)

  const versiApp = computed(() => current.value.versi_app || DEFAULT_APP_SETTING.versi_app)

  const apply = (setting: AppSetting) => {
    current.value = {
      ...DEFAULT_APP_SETTING,
      ...setting,
    }

    error.value = null
  }

  const load = (force = false): Promise<void> => {
    if (!force && hasLoaded.value) {
      return Promise.resolve()
    }

    if (!force && loadPromise) {
      return loadPromise
    }

    const requestId = ++requestVersion

    loading.value = true
    error.value = null

    const request = settingsApi
      .get()
      .then((setting) => {
        if (requestId !== requestVersion) return

        apply(setting)
        hasLoaded.value = true
      })
      .catch((requestError) => {
        if (requestId !== requestVersion) return

        error.value = normalizeApiError(requestError).message
      })
      .finally(() => {
        if (requestId === requestVersion) {
          loading.value = false
        }
      })

    loadPromise = request

    void request.then(() => {
      if (loadPromise === request) {
        loadPromise = null
      }
    })

    return request
  }

  const update = async (payload: UpdateSettingPayload): Promise<void> => {
    const requestId = ++requestVersion

    // GET yang masih berjalan tidak boleh menimpa hasil update.
    loading.value = false
    loadPromise = null

    saving.value = true

    try {
      const setting = await settingsApi.update(payload)

      if (requestId !== requestVersion) return

      apply(setting)
      hasLoaded.value = true
    } catch (requestError) {
      if (requestId !== requestVersion) throw requestError

      const apiError: ApiError = normalizeApiError(requestError)
      error.value = apiError.message
      throw apiError
    } finally {
      saving.value = false
    }
  }

  const uploadLogo = async (file: File): Promise<void> => {
    const requestId = ++requestVersion

    loading.value = false
    loadPromise = null

    saving.value = true

    try {
      const setting = await settingsApi.uploadLogo(file)

      if (requestId !== requestVersion) return

      apply(setting)
      hasLoaded.value = true
    } catch (requestError) {
      if (requestId !== requestVersion) throw requestError

      const apiError: ApiError = normalizeApiError(requestError)
      error.value = apiError.message
      throw apiError
    } finally {
      saving.value = false
    }
  }

  return {
    current,
    loading,
    saving,
    error,
    loaded,
    namaApp,
    versiApp,
    load,
    update,
    uploadLogo,
  }
})
