/**
 * Domain navigasi produk Management System.
 *
 * Hanya rute yang aktif dipakai setelah rollback BI V2.
 */

export const NAV_SECTIONS = [
  'Manajemen Operasional',
  'Manajemen Keuangan',
  'Administrasi',
] as const

export type NavSection = (typeof NAV_SECTIONS)[number]

const SECTION_PREFIXES: ReadonlyArray<readonly [string, NavSection]> = [
  // Manajemen Operasional
  ['/orders', 'Manajemen Operasional'],
  ['/payments', 'Manajemen Operasional'],
  ['/pembayaran', 'Manajemen Operasional'],
  ['/customers', 'Manajemen Operasional'],
  ['/laundry-process', 'Manajemen Operasional'],
  ['/pickup-delivery', 'Manajemen Operasional'],
  ['/regions', 'Manajemen Operasional'],

  // Manajemen Keuangan
  ['/keuangan/', 'Manajemen Keuangan'],

  // Administrasi
  ['/admin/', 'Administrasi'],
  ['/users', 'Administrasi'],
  ['/settings', 'Administrasi'],
  ['/account', 'Administrasi'],

  // Route operasional lama.
  ['/services', 'Manajemen Operasional'],
  ['/service-times', 'Manajemen Operasional'],
  ['/payment-methods', 'Manajemen Operasional'],
  ['/notifications', 'Manajemen Operasional'],

  // Laporan lama tetap terbaca sebagai bagian keuangan.
  ['/reports', 'Manajemen Keuangan'],
]

/**
 * Menentukan domain tampilan dari path. Path yang tidak dipetakan
 * mengembalikan undefined agar breadcrumb tidak menampilkan domain
 * yang menyesatkan.
 */
export const resolveNavigationSection = (path: string): NavSection | undefined => {
  const cleanPath = path.replace(/\/+$/, '') || '/'

  const match = SECTION_PREFIXES.find(
    ([prefix]) => cleanPath === prefix || cleanPath.startsWith(`${prefix}/`),
  )

  return match?.[1]
}
