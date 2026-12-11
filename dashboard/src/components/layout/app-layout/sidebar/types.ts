import type { Component } from 'vue'

export type MenuType = 'main' | 'others' | string

export interface SubItem {
  name: string
  path: string
  icon: Component
  pro?: boolean
  new?: boolean
  target?: string
  /** Izin backend yang diperlukan agar submenu ini ditampilkan. */
  permission?: string
}

/** Kelompok submenu opsional, dipakai untuk merapikan daftar yang panjang. */
export interface SubItemGroup {
  label: string
  items: SubItem[]
}

export interface NavItem {
  name: string
  icon: Component
  path?: string
  new?: boolean
  target?: string
  disabled?: boolean
  /** Permission backend yang diperlukan agar menu ditampilkan. */
  permission?: string
  /** Label alternatif untuk role yang hanya memiliki akses baca. */
  readOnlyName?: string
  /** Item hanya ditampilkan untuk role Admin. */
  adminOnly?: boolean
  /** Item tetap tampil sebagai "Segera" untuk Owner/Admin dan aktif untuk Karyawan. */
  karyawanOnly?: boolean
  /** Item disembunyikan untuk role tertentu (mis. kurir dan karyawan). */
  hiddenForRoles?: readonly string[]
  /**
   * Kelompok fungsi pada sidebar Admin. Role lain mengabaikan field ini
   * dan tetap memakai dua bagian Menu / Lainnya.
   */
  section?: string
  subItems?: SubItem[]
  /** Versi berkelompok dari subItems; dipakai role tertentu agar navigasi lebih rapi. */
  subItemGroups?: SubItemGroup[]
  /**
   * Memisahkan aksi navigasi menu induk dari tombol buka/tutup submenu.
   * Dipakai mis. BI V2 pada sidebar Owner.
   */
  splitNavigation?: boolean
}
