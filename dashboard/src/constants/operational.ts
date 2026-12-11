/**
 * Konstanta untuk domain Operasional.
 *
 * Berisi label, warna, dan transisi yang digunakan di seluruh UI
 * operational. Semua nilai ini berasal dari kontrak V2 backend.
 */

/** Status pesanan utama beserta label dan warna */
export const ORDER_STATUS_LABELS: Record<string, string> = {
  menunggu: 'Menunggu giliran',
  diproses: 'Diproses',
  siap_diambil: 'Siap diambil',
  selesai: 'Selesai',
  dibatalkan: 'Dibatalkan',
}

export const ORDER_STATUS_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  menunggu: 'gray',
  diproses: 'info',
  siap_diambil: 'warning',
  selesai: 'success',
  dibatalkan: 'error',
}

/** Transisi status pesanan utama (main flow) */
export const ORDER_STATUS_TRANSITIONS: Record<string, string[]> = {
  menunggu: ['diproses', 'dibatalkan'],
  diproses: ['siap_diambil'],
  siap_diambil: ['selesai'],
  selesai: [],
  dibatalkan: [],
}

/** Status pembayaran V2 */
export const PAYMENT_STATUS_LABELS: Record<string, string> = {
  berhasil: 'Berhasil',
  menunggu: 'Menunggu konfirmasi',
  dibatalkan: 'Dibatalkan',
  kedaluwarsa: 'Kedaluwarsa',
}

export const PAYMENT_STATUS_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  berhasil: 'success',
  menunggu: 'warning',
  dibatalkan: 'error',
  kedaluwarsa: 'error',
}

/** Jenis pembayaran */
export const PAYMENT_TYPE_LABELS: Record<string, string> = {
  dp: 'DP (uang muka)',
  angsuran: 'Angsuran',
  pelunasan: 'Pelunasan',
}

/** Status tugas antar-jemput V2 */
export const TASK_STATUS_LABELS: Record<string, string> = {
  menunggu_verifikasi: 'Menunggu verifikasi',
  menunggu: 'Menunggu',
  ditugaskan: 'Ditugaskan',
  menuju_lokasi: 'Menuju lokasi',
  barang_diambil: 'Barang diambil',
  barang_diantar: 'Barang diantarkan',
  menuju_laundry: 'Menuju laundry',
  gagal: 'Gagal',
}

export const TASK_STATUS_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  menunggu_verifikasi: 'gray',
  menunggu: 'warning',
  ditugasku: 'info',
  menuju_lokasi: 'info',
  barang_diambil: 'warning',
  barang_diantar: 'info',
  menuju_laundry: 'info',
  gagal: 'error',
}

/** Transisi status tugas */
export const TASK_TRANSITIONS: Record<string, string[]> = {
  menunggu_verifikasi: ['menunggu', 'gagal'],
  menunggu: ['ditugaskan', 'gagal'],
  ditugaskan: ['menuju_lokasi', 'gagal'],
  menuju_lokasi: ['barang_diambil', 'barang_diantar', 'menuju_laundry', 'gagal'],
  barang_diambil: ['barang_diantar', 'menuju_laundry', 'gagal'],
  barang_diantar: ['menuju_laundry', 'gagal'],
  menuju_laundry: ['selesai', 'gagal'],
  gagal: [],
}

/** Tipe fulfillment (antara jemput/antarkan) */
export const FULFILLMENT_TYPE_LABELS: Record<string, string> = {
  delivery: 'Delivery',
  dropoff: 'Drop-off',
  pickup_outlet: 'Pickup Outlet',
}

/** Level wilayah */
export const REGION_LEVEL_LABELS: Record<string, string> = {
  provinsi: 'Provinsi',
  kota_kabupaten: 'Kota/Kabupaten',
  kecamatan: 'Kecamatan',
  desa: 'Desa',
}

/** Level wilayah urutan (untuk hierarki) */
export const REGION_LEVEL_ORDER: Record<string, number> = {
  provinsi: 1,
  kota_kabupaten: 2,
  kecamatan: 3,
  desa: 4,
}

/** Warna badge status pesanan */
export const ORDER_STATUS_BADGE_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  menunggu: 'gray',
  diproses: 'info',
  siap_diambil: 'warning',
  selesai: 'success',
  dibatalkan: 'error',
}

/** Warna badge status pembayaran */
export const PAYMENT_STATUS_BADGE_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  berhasil: 'success',
  menunggu: 'warning',
  dibatalkan: 'error',
  kedaluwarsa: 'error',
}

/** Warna badge status tugas */
export const TASK_STATUS_BADGE_COLORS: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'error' | 'gray'> = {
  menunggu_verifikasi: 'gray',
  menunggu: 'warning',
  ditugasku: 'info',
  menuju_lokasi: 'info',
  barang_diambil: 'warning',
  barang_diantar: 'info',
  menuju_laundry: 'info',
  gagal: 'error',
}

/** Mapping kode wilayah (digunakan saat form pelanggan/orders) */
export const PROVINSI_CODES: string[] = [
  'ACEH',
  'SUMATERA UTARA',
  'SUMATERA BARAT',
  'RIAU',
  'JAMBI',
  'BENGKULU',
  'DAERAH ISTIMEDA YOGYAKARTA',
  'JATENG',
  'JATI BARAT',
  'BANTUL',
  'LAMPUNG',
  'KEBUMEN',
  'BANYUMAS',
  'DI YOGYAKARTA',
  'JAWA TIMUR',
  'JAWA BARAT',
  'BANTEN',
  'LAMPUNG',
  'BALI',
  'NUSA TENGGARA BARAT',
  'NUSA TENGGARA TIMUR',
  'SULAWESI UTARA',
  'SULAWESI TENGAH',
  'SULAWESI SELATAN',
  'SULAWESI TENGGARA',
  'GORONTALO',
  'MALUKU',
  'MALUKU UTARA',
  'PAPUA',
  'PAPUA BARAT',
]

/** Nama metode pembayaran standar (dari metode pembayaran V2) */
export type PaymentMethodOption = {
  id: number
  nama_metode: string
  kode: string
}

/** Opsi metode pembayaran untuk form */
export const DEFAULT_PAYMENT_METHODS: PaymentMethodOption[] = [
  { id: 1, nama_metode: 'Transfer Bank', kode: 'TRANSFER' },
  { id: 2, nama_metode: 'QRIS', kode: 'QRIS' },
  { id: 3, nama_metode: 'Cash', kode: 'CASH' },
]