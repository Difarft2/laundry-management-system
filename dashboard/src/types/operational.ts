/** Tipe frontend untuk Operational domain V2 - disederhanakan untuk compat V2 API */

// Order V2
export type OrderStatus = 'menunggu' | 'diproses' | 'siap_diambil' | 'selesai' | 'dibatalkan'

export interface OrderCustomer {
  nama: string
  no_hp: string
  alamat: string | null
}

export interface OrderDetail {
  id_detail_pesanan: number
  id_layanan: number
  nama_layanan: string
  harga_satuan: number
  jumlah: number
  satuan: 'kg' | 'pcs'
  subtotal: number
  catatan: string | null
  jenis_finishing?: string | null
}

// Payment V2
export type PaymentStatus = 'berhasil' | 'menunggu' | 'dibatalkan' | 'kedaluwarsa'
export type PaymentType = 'dp' | 'angsuran' | 'pelunasan'

export interface PaymentAttempt {
  id_pembayaran: number | string
  kode_pembayaran: string | null
  id_percobaan: string | null
  parent_attempt_id: number | string | null
  attempt_no: number | string
  is_latest_attempt: boolean
  id_metode_pembayaran: number | string | null
  nama_metode: string | null
  kode_metode: string | null
  id_user: number | string | null
  nama_user: string | null
  sumber: string | null
  jumlah_bayar: number | string
  amount_received: number | string
  amount_applied: number | string
  change_amount: number | string | null
  jenis_pembayaran: PaymentType
  status_pembayaran: PaymentStatus
  expires_at: string | null
  expired_at: string | null
  verified_at: string | null
  rejected_at: string | null
  reopened_at: string | null
  reopen_count: number
  catatan: string | null
  idempotency_key: string | null
  payload_hash: string | null
  created_at: string
  updated_at: string
}

export interface Payment {
  id_pembayaran: number | string
  kode_pembayaran: string | null
  id_pesanan: number | string
  kode_pesanan: string | null
  total_harga: number | string | null
  user?: { id: number; name: string; no_hp: string } | null
  attempt_no: number | string
  is_latest_attempt: boolean
  status_pembayaran: PaymentStatus
  jenis_pembayaran: PaymentType
  jumlah_bayar: number | string
  amount_received: number | string
  amount_applied: number | string
  change_amount: number | string | null
  expires_at: string | null
  expired_at: string | null
  verified_at: string | null
  rejected_at: string | null
  reopened_at: string | null
  reopen_count: number
  catatan: string | null
  created_at: string
  updated_at: string
}

// Customer V2
export interface BiCustomer {
  id_customer: number | string
  kode_customer: string | null
  nama_customer: string
  nama: string | null
  no_hp: string
  alamat: string | null
  provinsi_code: string | null
  kota_kabupaten_code: string | null
  kecamatan_code: string | null
  status_validasi: string | null
  sumber: string | null
  total_order: number | string | null
  total_pendapatan: number | string | null
  created_at: string | null
}

// Task V2
export type TaskStatus = 'menunggu_verifikasi' | 'menunggu' | 'ditugasku' | 'menuju_lokasi' | 'barang_diambil' | 'barang_diantar' | 'menuju_laundry' | 'gagal'

export interface TaskV2 {
  id_antar_jemput: number | string
  sumber: 'internal' | 'landing'
  jenis_antar_jemput: 'penjemputan' | 'pengantaran'
  status_antar_jemput: TaskStatus
  alamat_tujuan: string
  nama_penerima: string | null
  no_hp_penerima: string | null
  provinsi_code: string | null
  kota_kabupaten_code: string | null
  kecamatan_code: string | null
  jadwal: string | null
  tanggal_selesai: string | null
  catatan: string | null
  biaya_aktual: number | string | null
  verified_at: string | null
  verified_by: string | null
  void_at: string | null
  void_by: string | null
  void_reason: string | null
  id_kurir: number | string | null
  kurir?: { id: number; name: string; no_hp: string } | null
  pesanan?: { id_pesanan: number; kode_pesanan: string; status_pesanan: string } | null
  created_at: string | null
  updated_at: string | null
}

// Region V2
export type RegionLevel = 'provinsi' | 'kota_kabupaten' | 'kecamatan' | 'desa'

export interface RegionV2 {
  id_region: number | string
  code: string | null
  nama: string | null
  level: RegionLevel
  parent_code: string | null
  parent_name: string | null
  source: string | null
  version: string | null
  aktif: boolean
  provinsi: string | null
  kota: string | null
  kota_kabupaten: string | null
  kecamatan: string | null
  desa: string | null
}