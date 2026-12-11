import type { RoleBadgeColor } from './roles'

export interface OrderStatusOption {
  value: string
  label: string
  color: RoleBadgeColor
}

export const ORDER_STATUS_OPTIONS: OrderStatusOption[] = [
  { value: 'menunggu', label: 'Menunggu', color: 'gray' },
  { value: 'diproses', label: 'Diproses', color: 'info' },
  { value: 'siap_diambil', label: 'Siap diambil', color: 'warning' },
  { value: 'selesai', label: 'Selesai', color: 'success' },
  { value: 'dibatalkan', label: 'Dibatalkan', color: 'error' },
]

/**
 * Urutan status utama yang dapat dilalui lewat scan QR. `siap_diambil`
 * adalah titik serah-terima sebelum pesanan benar-benar selesai. Status
 * `dibatalkan` tidak termasuk karena bukan bagian alur maju.
 */
export const LAUNDRY_STATUS_FLOW: string[] = [
  'menunggu',
  'diproses',
  'siap_diambil',
  'selesai',
]

export const nextLaundryStatus = (status: string): string | null => {
  const index = LAUNDRY_STATUS_FLOW.indexOf(status)
  if (index === -1 || index === LAUNDRY_STATUS_FLOW.length - 1) return null
  return LAUNDRY_STATUS_FLOW[index + 1] ?? null
}

/** Status pesanan utama yang setara dengan tahapan proses laundry. */
export const mainStatusOfProcess = (status: string): string | null => {
  if (status === 'menunggu') return 'menunggu'
  if (status === 'diproses') return 'menunggu'
  // Proses selesai berarti barang siap diserahkan, bukan sudah diserahkan.
  if (status === 'selesai') return 'siap_diambil'
  return null
}

/** Label warna untuk status proses utama (hanya menunggu/selesai). */
const MAIN_STATUS_META: Record<string, { label: string; color: RoleBadgeColor }> = {
  menunggu: { label: 'Menunggu', color: 'gray' },
  selesai: { label: 'Selesai', color: 'success' },
}

/** Label warna untuk status proses utama. */
export const mainStatusLabel = (status: string): string =>
  MAIN_STATUS_META[status as keyof typeof MAIN_STATUS_META]?.label ?? status

export const mainStatusColor = (status: string): RoleBadgeColor =>
  MAIN_STATUS_META[status as keyof typeof MAIN_STATUS_META]?.color ?? 'gray'

/** Alias untuk kebalikan ke label order status lama (diproses -> info). */
export const orderStatusLegacyLabel = (status: string): string => {
  const map: Record<string, RoleBadgeColor> = {
    menunggu: 'gray',
    diproses: 'info',
    siap_diambil: 'warning',
    selesai: 'success',
    dibatalkan: 'error',
  }
  return map[status] ?? 'gray'
}

const FINISHING_LABELS: Record<string, string> = {
  lipat: 'Lipat',
  setrika: 'Setrika',
  tanpa_finishing: 'Tanpa finishing',
}

export const finishingLabel = (status?: string | null): string =>
  status ? FINISHING_LABELS[status] : '-'

const statusMap = new Map(ORDER_STATUS_OPTIONS.map((opt) => [opt.value, opt]))

export const orderStatusLabel = (status: string): string =>
  statusMap.get(status as string)?.label ?? status

export const orderStatusColor = (status: string): RoleBadgeColor =>
  statusMap.get(status as string)?.color ?? 'gray'