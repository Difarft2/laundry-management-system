<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Sidebar, SidebarContent, useSidebar } from '@/components/ui/sidebar'
import { navItems, othersItems } from './data'
import AppSidebarHeader from './SidebarHeader.vue'
import SidebarNavGroup from './SidebarNavGroup.vue'
import SidebarWidget from './SidebarWidget.vue'
import type { MenuType, NavItem, SubItem } from './types'
import { useAuthStore } from '@/stores/auth'
import { ROLES } from '@/constants/roles'

const auth = useAuthStore()

const isReadOnlyRole = computed(() => auth.role === 'owner' || auth.role === 'admin')
const isKaryawan = computed(() => auth.role === 'karyawan')
const isAdmin = computed(() => auth.role === 'admin')
const isOwner = computed(() => auth.role === 'owner')

/** Menu master data yang tidak ditampilkan pada dashboard karyawan. */
const hiddenForKaryawan = new Set(['/services', '/service-times', '/payment-methods'])

const isSubItemVisible = (subItem: SubItem) =>
  !subItem.permission || auth.hasPermission(subItem.permission)

// Dua item "Dashboard": '/' (operasional lama) dan '/employee/dashboard' (Employee Experience).
// Tampilkan tepat satu agar tidak ada entri Dashboard ganda di sidebar.
const isDashboardVisibleForRole = (path?: string): boolean => {
  if (path === '/') return !isKaryawan.value
  if (path === '/employee/dashboard') return isKaryawan.value
  return true
}

const visibleItems = (items: NavItem[]) =>
  items
    .filter((item) => {
      if (!isDashboardVisibleForRole(item.path)) {
        return false
      }

      if (isKaryawan.value && item.path && hiddenForKaryawan.has(item.path)) {
        return false
      }

      // NOTE: Role-based visibility per Owner-approved contract.
      // Path matching checks path segment, not exact full path.
      const pathSegments = item.path ? item.path.split('/').filter(Boolean) : []

      // Owner: Customers, Regions, Audit Log tidak tampil.
      // Pengeluaran TAMPIL untuk Owner (dikelola Owner).
      if (isOwner.value) {
        const hiddenForOwner = ['customers', 'regions', 'audit-log']
        if (hiddenForOwner.some((seg) => pathSegments.includes(seg))) {
          return false
        }
      }

      // Admin: Customers, Regions, Audit Log, Refund, Pengeluaran tidak tampil.
      if (isAdmin.value) {
        const hiddenForAdmin = ['refund', 'customers', 'regions', 'audit-log', 'expenses']
        if (hiddenForAdmin.some((seg) => pathSegments.includes(seg))) {
          return false
        }
      }

      if (item.adminOnly && !auth.hasRole('admin')) {
        return false
      }

      if (item.hiddenForRoles?.some((role) => auth.hasRole(role))) {
        return false
      }

      const subItems = item.subItemGroups?.flatMap((group) => group.items) ?? item.subItems

      if (subItems?.length && subItems.every((subItem) => !isSubItemVisible(subItem))) {
        return false
      }

      return !item.permission || auth.hasPermission(item.permission)
    })
    .map((item) => {
      // Requirement 7: Rename Logistics to Kurir for Owner/Admin.
      if (item.path === '/pickup-delivery' && (isOwner.value || isAdmin.value)) {
        item.name = 'Kurir'
      }

      // Requirement 6: Proses Laundry tetap tampil untuk Owner/Admin sebagai read-only
      // (bukan disabled/"Segera"). Karyawan tetap punya akses penuh.
      if (item.karyawanOnly && isReadOnlyRole.value) {
        return {
          ...item,
          subItems: undefined,
          subItemGroups: undefined,
          disabled: false,
        }
      }

      const visibleSubItems = item.subItems?.filter(isSubItemVisible)

      // Admin dan Owner memakai submenu BI V2 berkelompok.
      const visibleGroups =
        (isAdmin.value || isOwner.value) && item.subItemGroups?.length
          ? item.subItemGroups
              .map((group) => ({ ...group, items: group.items.filter(isSubItemVisible) }))
              .filter((group) => group.items.length > 0)
          : undefined

      const filtered: NavItem = {
        ...item,
        // Badge NEW disembunyikan untuk Owner dan Admin.
        new: isReadOnlyRole.value ? undefined : item.new,
        subItems: visibleGroups
          ? undefined
          : visibleSubItems?.length
            ? visibleSubItems
            : undefined,
        subItemGroups: visibleGroups?.length ? visibleGroups : undefined,
        // Owner & Admin: klik menu induk membuka Ringkasan, tombol panah terpisah untuk submenu.
        splitNavigation: undefined,
      }

      return isReadOnlyRole.value && filtered.readOnlyName
        ? { ...filtered, name: filtered.readOnlyName }
        : filtered
    })

/** Urutan kelompok fungsi sidebar Management System. Item tanpa section jatuh ke Lainnya. */
const ADMIN_SECTIONS = ['Manajemen Operasional', 'Manajemen Keuangan', 'Administrasi']

const KARYAWAN_SECTIONS = ['Manajemen Operasional', 'Manajemen Keuangan', 'Histori']

const menuSections = computed<{ type: MenuType; label: string; items: NavItem[] }[]>(() => {
  const main = visibleItems(navItems)
  const others = visibleItems(othersItems)

  // Admin dan Owner memakai kelompok fungsi 3 domain.
  if (isAdmin.value || isOwner.value) {
    const grouped = new Map<string, NavItem[]>()
    for (const item of [...main, ...others]) {
      const label = item.section ?? 'Lainnya'
      grouped.set(label, [...(grouped.get(label) ?? []), item])
    }

    return [...ADMIN_SECTIONS, 'Lainnya']
      .filter((label) => grouped.has(label))
      .map((label) => ({ type: label, label, items: grouped.get(label)! }))
  }

  // Karyawan: pisahkan Manajemen Keuangan dari Histori.
  const grouped = new Map<string, NavItem[]>()
  for (const item of [...main, ...others]) {
    const label = item.section ?? 'Histori'
    grouped.set(label, [...(grouped.get(label) ?? []), item])
  }

  return [...KARYAWAN_SECTIONS]
    .filter((label) => grouped.has(label))
    .map((label) => ({ type: label, label, items: grouped.get(label)! }))
})

const findMatchingSubmenu = (path: string) => {
  for (const section of menuSections.value) {
    for (let index = 0; index < section.items.length; index++) {
      const nav = section.items[index]
      const hasMatchingSubItem =
        nav.subItems?.some((subItem) => subItem.path === path) ||
        nav.subItemGroups?.some((group) => group.items.some((subItem) => subItem.path === path)) ||
        (nav.splitNavigation && nav.path === path)

      if (hasMatchingSubItem) {
        return { type: section.type, index }
      }
    }
  }
  return null
}

const route = useRoute()
const { open, isMobile, isHovered } = useSidebar()

const pathname = computed(() => route.path)

const showContent = computed(() => open.value || isHovered.value || isMobile.value)

const openSubmenu = ref<{ type: MenuType; index: number } | null>(
  findMatchingSubmenu(pathname.value),
)

watch(pathname, (path) => {
  openSubmenu.value = findMatchingSubmenu(path)
})

const handleSubmenuToggle = (index: number, menuType: MenuType) => {
  const prevOpenSubmenu = openSubmenu.value
  if (prevOpenSubmenu && prevOpenSubmenu.type === menuType && prevOpenSubmenu.index === index) {
    openSubmenu.value = null
    return
  }
  openSubmenu.value = { type: menuType, index }
}
</script>

<template>
  <Sidebar side="left" collapsible="icon">
    <AppSidebarHeader :show-content="showContent" />

    <SidebarContent class="overflow-y-auto px-5 duration-300 ease-linear">
      <nav class="mb-6">
        <div class="flex flex-col gap-4">
          <SidebarNavGroup
            v-for="section in menuSections"
            :key="section.type"
            :label="section.label"
            :menu-type="section.type"
            :items="section.items"
            :open-submenu="openSubmenu"
            :show-content="showContent"
            :pathname="pathname"
            @toggle-submenu="handleSubmenuToggle"
          />
        </div>
      </nav>
      <SidebarWidget v-if="showContent" />
    </SidebarContent>
  </Sidebar>
</template>
