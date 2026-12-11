import {
  BanknoteUndoIcon,
  BarChartIcon,
  BoxIcon,
  BoxTappedIcon,
  CartIcon,
  ChevronUpDownIcon,
  ClockIcon,
  DatabaseIcon,
  DollarIcon,
  DownloadIcon,
  EyeIcon,
  FolderIcon,
  FolderOpenIcon,
  GearIcon,
  HourglassIcon,
  InboxIcon,
  KeyIcon,
  LayoutGridIcon,
  ListIcon,
  MapIcon,
  PieChartIcon,
  TableIcon,
  TagIcon,
  TaskIcon,
  TicketIcon,
  TruckDeliveryIcon,
  UserCircleIcon,
  UsersIcon,
} from '@/icons/layout'
import type { NavItem, SubItemGroup } from './types'

// ── Dashboard (standalone) ──────────────────────────────────────────────────
export const dashboardItem: NavItem = {
  icon: LayoutGridIcon,
  name: 'Dashboard',
  path: '/',
  section: 'Manajemen Operasional',
}

// ── Dashboard Karyawan (Employee Experience) ───────────────────────────────────
export const employeeDashboardItem: NavItem = {
  icon: LayoutGridIcon,
  name: 'Dashboard',
  path: '/employee/dashboard',
  permission: 'employee.dashboard.view',
  section: 'Manajemen Operasional',
}

// ── Manajemen Operasional ───────────────────────────────────────────────────
export const operationalItems: NavItem[] = [
  {
    icon: CartIcon,
    name: 'Pesanan',
    readOnlyName: 'Riwayat Pesanan',
    path: '/orders',
    permission: 'orders.view',
    section: 'Manajemen Operasional',
  },
  {
    icon: TaskIcon,
    name: 'Proses Laundry',
    path: '/laundry-process',
    permission: 'laundry.view',
    section: 'Manajemen Operasional',
    // Requirement 6: Owner/Admin dapat melihat (read-only), Karyawan full access.
  },
  {
    icon: TruckDeliveryIcon,
    name: 'Kurir',
    path: '/pickup-delivery',
    permission: 'delivery.view',
    section: 'Manajemen Operasional',
  },
]

// ── Manajemen Keuangan ────────────────────────────────────────────────────────
export const financeItems: NavItem[] = [
  {
    icon: BanknoteUndoIcon,
    name: 'Pembayaran',
    path: '/pembayaran',
    permission: 'payments.view',
    section: 'Manajemen Keuangan',
    // Halaman operasional khusus: cari pesanan dengan sisa tagihan lalu catat pembayaran.
  },
  {
    icon: BanknoteUndoIcon,
    name: 'Riwayat Pembayaran',
    readOnlyName: 'Riwayat Pembayaran',
    path: '/payments',
    permission: 'payments.view',
    section: 'Manajemen Keuangan',
  },
  {
    icon: BanknoteUndoIcon,
    name: 'Rekap Harian',
    path: '/keuangan/rekap-harian',
    permission: 'employee.daily-recap.view',
    section: 'Manajemen Keuangan',
  },
]

// ── Administrasi ────────────────────────────────────────────────────────────
export const adminItems: NavItem[] = [
  {
    icon: UsersIcon,
    name: 'Pengguna',
    path: '/admin/pengguna',
    permission: 'users.view',
    section: 'Administrasi',
  },
  {
    icon: KeyIcon,
    name: 'Role & Permission',
    path: '/admin/role-permission',
    permission: 'roles.manage',
    section: 'Administrasi',
  },
  {
    icon: GearIcon,
    name: 'Pengaturan Sistem',
    path: '/admin/pengaturan',
    permission: 'settings.manage',
    section: 'Administrasi',
  },
]

// ── Legacy items (tidak tampil di sidebar utama) ────────────────────────────
export const legacyItems: NavItem[] = [
  {
    icon: TagIcon,
    name: 'Layanan',
    path: '/services',
    permission: 'services.view',
    section: 'Manajemen Operasional',
  },
  {
    icon: ClockIcon,
    name: 'Waktu Layanan',
    path: '/service-times',
    permission: 'service-times.view',
    section: 'Manajemen Operasional',
  },
  {
    icon: DollarIcon,
    name: 'Metode Pembayaran',
    path: '/payment-methods',
    permission: 'payment-methods.view',
    section: 'Manajemen Operasional',
  },
  {
    icon: BarChartIcon,
    name: 'Laporan & Histori',
    path: '/reports',
    permission: 'reports.view',
    section: 'Manajemen Keuangan',
    hiddenForRoles: ['admin'],
  },
]

// ── Legacy exports untuk backward compatibility ─────────────────────────────
// Employee Dashboard ditambahkan ke navItems agar karyawan bisa mengaksesnya dari sidebar
export const navItems: NavItem[] = [dashboardItem, employeeDashboardItem, ...operationalItems]

export const othersItems: NavItem[] = [...adminItems, ...legacyItems, ...financeItems]
