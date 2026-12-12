interface SettingsResponse {
  success: boolean
  data: {
    nama_app?: string | null
    nomor_laundry?: string | null
  }
}

// GET /api/v1/settings bersifat publik di backend; tidak butuh landing key.
export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig(event)
  const apiBase = String(config.public.apiBase || '').replace(/\/+$/, '')

  try {
    const response = await $fetch<SettingsResponse>(`${apiBase}/v1/settings`, {
      headers: { Accept: 'application/json' },
      timeout: 10000,
    })

    return {
      nama_app: response.data?.nama_app ?? '',
      nomor_laundry: response.data?.nomor_laundry ?? '',
    }
  } catch {
    throw createError({ statusCode: 502, statusMessage: 'Pengaturan aplikasi tidak dapat dimuat.' })
  }
})
