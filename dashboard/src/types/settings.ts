export interface AppSetting {
  id_setting: number
  nama_app: string
  versi_app: string
  logo_path: string | null
  logo_url: string | null
  nomor_laundry: string
  alamat: string | null
  google_maps_url: string | null
  latitude: number | null
  longitude: number | null
  updated_at?: string | null
}

export interface UpdateSettingPayload {
  nama_app: string
  versi_app: string
  nomor_laundry: string
  alamat: string
  google_maps_url: string
  logo_path?: string | null
}

/**
 * Nilai fallback ketika API belum berhasil memuat pengaturan.
 * Pengaturan sebenarnya tetap bersumber dari API global.
 */
export const DEFAULT_APP_SETTING: AppSetting = {
  id_setting: 1,
  nama_app: 'Laundry Management System',
  versi_app: '1.0.0',
  logo_path: null,
  logo_url: null,
  nomor_laundry: '081217931918',
  alamat: null,
  google_maps_url: null,
  latitude: null,
  longitude: null,
}
