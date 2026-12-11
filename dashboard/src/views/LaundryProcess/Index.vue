<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ProcessDetailDialog from '@/components/main/laundry-process/ProcessDetailDialog.vue'
import CreateDeliveryDialog from '@/components/main/orders/CreateDeliveryDialog.vue'
import MetricsGrid from '@/components/main/dashboard/laundry/MetricsGrid.vue'
import UpdateOrderStatusDialog from '@/components/main/orders/UpdateOrderStatusDialog.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group'
import {
  Pagination,
  PaginationContent,
  PaginationEllipsis,
  PaginationItem,
  PaginationLink,
  PaginationNext,
  PaginationPrevious,
} from '@/components/ui/pagination'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHeader, TableRow } from '@/components/ui/table'
import {
  orderStatusColor,
  orderStatusLabel,
  ORDER_STATUS_OPTIONS,
  mainStatusLabel,
  mainStatusColor,
} from '@/constants/orders'
import { useAutoRefresh } from '@/composables/useAutoRefresh'
import { mapMetrics } from '@/components/main/dashboard/laundry/mapping'
import {
  InboxIcon,
  LoaderCircleIcon,
  SearchIcon,
} from '@/icons/layout'
import { normalizeApiError } from '@/services/http'
import { ordersApi } from '@/services/orders'
import type { DashboardMetricsApi } from '@/services/dashboard'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import type { Order, OrderStatus } from '@/types/order'
import type { PaginationMeta } from '@/types/auth'
import { formatDateTime } from '@/utils/format'
import { hasActiveDelivery } from '@/utils/order-delivery'

type ProcessView = 'summary' | 'queue' | 'processing' | 'ready' | 'history'

interface ViewConfig {
  title: string
  subtitle: string
  defaultStatus?: OrderStatus
}

const VIEW_CONFIG: Record<ProcessView, ViewConfig> = {
  summary: {
    title: 'Ringkasan Proses',
    subtitle: 'Pantau beban kerja laundry hari ini dari data dashboard resmi.',
  },
  queue: {
    title: 'Antrean Laundry',
    subtitle: 'Pesanan yang menunggu giliran untuk mulai dikerjakan.',
    defaultStatus: 'menunggu',
  },
  processing: {
    title: 'Sedang Diproses',
    subtitle: 'Pesanan yang sedang dikerjakan tanpa perhitungan tahap pencucian.',
    defaultStatus: 'diproses',
  },
  ready: {
    title: 'Siap Diambil',
    subtitle: 'Pengerjaan selesai, menunggu pengambilan atau pengantaran.',
    defaultStatus: 'siap_diambil',
  },
  history: {
    title: 'Riwayat Proses',
    subtitle: 'Pekerjaan yang sudah selesai. Ubah filter status untuk melihat yang dibatalkan.',
    defaultStatus: 'selesai',
  },
}

const route = useRoute()
const auth = useAuthStore()
const dashboard = useDashboardStore()

const view = computed<ProcessView>(() => {
  const value = route.meta.processView as ProcessView | undefined
  return value && value in VIEW_CONFIG ? value : 'summary'
})
const config = computed(() => VIEW_CONFIG[view.value])
// Owner/Admin read the process board but must not mutate status; only Karyawan may.
const canUpdateStatus = computed(
  () => auth.role === 'karyawan' && auth.hasPermission('orders.update-status'),
)
const roleLabel = computed(() => {
  const r = auth.role
  if (r === 'owner') return 'Owner'
  if (r === 'admin') return 'Admin'
  if (r === 'karyawan') return 'Karyawan'
  if (r === 'kurir') return 'Kurir'
  return 'Pengguna'
})
const roleColor = computed(() => {
  const r = auth.role
  if (r === 'owner') return 'primary'
  if (r === 'admin') return 'info'
  if (r === 'karyawan') return 'warning'
  if (r === 'kurir') return 'success'
  return 'gray'
})

const orders = ref<Order[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(false)
const loadError = ref<string | null>(null)
const successMessage = ref<string | null>(null)

const search = ref('')
const statusFilter = ref<OrderStatus | 'all'>('all')
const dateFrom = ref('')
const dateTo = ref('')
const dateRangeDays = ref('7')
const page = ref(1)
const perPage = 15

const detailOpen = ref(false)
const detailId = ref<number | null>(null)
const actionOpen = ref(false)
const actionTarget = ref<Order | null>(null)

const deliveryOpen = ref(false)
const deliveryTarget = ref<Order | null>(null)
const handoverOpen = ref(false)
const handoverTarget = ref<Order | null>(null)

const canCreateDelivery = computed(() => auth.hasPermission('delivery.assign'))

const totalPages = computed(() => Math.max(1, meta.value?.last_page ?? 1))
const hasFilter = computed(
  () =>
    Boolean(search.value) ||
    statusFilter.value !== 'all' ||
    dateRangeDays.value !== '7' ||
    dateFrom.value !== '' ||
    dateTo.value !== '',
)

const emptyMetrics: DashboardMetricsApi = {
  totalOrders: 0,
  completedOrders: 0,
  revenue: 0,
  expenses: 0,
  activeEmployees: 0,
  activeCouriers: 0,
  pendingPickups: 0,
  newOrdersToday: 0,
  queueWashing: 0,
  washingInProgress: 0,
  readyForPickup: 0,
  doneToday: 0,
  unpaid: 0,
  waitingCourier: 0,
  onDelivery: 0,
  completedDeliveriesToday: 0,
}

const metrics = computed(() =>
  mapMetrics(dashboard.data?.data.metrics ?? emptyMetrics, 'karyawan').slice(0, 5),
)

const quantityOf = (order: Order): string => {
  const details = order.detail_pesanan ?? []
  if (details.length === 0) return '-'

  const firstUnit = details[0].satuan
  const sameUnit = details.every((detail) => detail.satuan === firstUnit)
  const total = details.reduce((sum, detail) => sum + Number(detail.jumlah || 0), 0)

  if (!sameUnit) return `${details.length} layanan`
  return `${total} ${firstUnit}${details.length > 1 ? ` · ${details.length} layanan` : ''}`
}

const serviceOf = (order: Order): string => {
  const details = order.detail_pesanan ?? []
  if (details.length === 0) return '-'
  const first = details[0].nama_layanan
  return details.length > 1 ? `${first} +${details.length - 1}` : first
}

const nextProcessOf = (order: Order): string | null => {
  // Mengembalikan status berikutnya berdasarkan status utama pesanan.
  // menunggu -> diproses, diproses -> siap_diambil. Siap diambil tidak
  // memiliki tombol pengerjaan (memakai aksi serah-terima 'Diambil').
  const transitions = order.allowed_status_transitions ?? []
  const allowed = transitions.find(
    (status) => status === 'diproses' || status === 'siap_diambil',
  )
  return allowed ?? null
}

const actionLabel = (order: Order): string => {
  const next = nextProcessOf(order)
  if (!next) return ''
  if (next === 'diproses') return 'Mulai Proses'
  if (next === 'siap_diambil') return 'Selesaikan Pengerjaan'
  return ''
}

const canAct = (order: Order): boolean =>
  Boolean(
    canUpdateStatus.value
    && (order.status_pesanan === 'menunggu' || order.status_pesanan === 'diproses')
    && nextProcessOf(order) !== null,
  )

const canConfirmPickup = (order: Order): boolean =>
  Boolean(
    canUpdateStatus.value
    && order.status_pesanan === 'siap_diambil'
    && order.allowed_status_transitions?.includes('selesai'),
  )

const canAntar = (order: Order): boolean =>
  Boolean(
    canCreateDelivery.value
    && order.status_pesanan === 'siap_diambil'
    && !hasActiveDelivery(order),
  )

const load = async (): Promise<void> => {
  loading.value = true
  loadError.value = null

  try {
    const days = Number(dateRangeDays.value || '7')
    const searchTerm = search.value.trim() || undefined
    const pad = (value: number): string => String(value).padStart(2, '0')
    const today = new Date()
    const endDate = new Date(today)
    const startDate = new Date(today)
    startDate.setDate(today.getDate() - (days - 1))

    // Pencarian menjangkau seluruh riwayat: tanpa batas tanggal saat mencari.
    // Tanpa pencarian, kirim rentang + include_active agar pekerjaan aktif di
    // luar rentang tetap terlihat.
    const result = await ordersApi.list({
      search: searchTerm,
      status: statusFilter.value === 'all' ? undefined : statusFilter.value,
      tanggal_mulai: searchTerm
        ? undefined
        : `${startDate.getFullYear()}-${pad(startDate.getMonth() + 1)}-${pad(startDate.getDate())}`,
      tanggal_selesai: searchTerm
        ? undefined
        : `${endDate.getFullYear()}-${pad(endDate.getMonth() + 1)}-${pad(endDate.getDate())}`,
      per_page: perPage,
      page: page.value,
      include_active: true,
    })

    orders.value = result.data
    meta.value = result.meta

    if (result.data.length === 0 && page.value > 1 && result.meta.last_page < page.value) {
      page.value = Math.max(1, result.meta.last_page)
      await load()
    }
  } catch (error) {
    loadError.value = normalizeApiError(error).message
  } finally {
    loading.value = false
  }
}

useAutoRefresh({
  intervalMs: 30_000,
  enabled: () => auth.isAuthenticated,
  refresh: async () => {
    await Promise.all([dashboard.refresh(), load()])
  },
})

const goToPage = (next: number) => {
  if (next < 1 || next > totalPages.value || next === page.value) return
  page.value = next
  void load()
}

const paginationPages = computed<(number | 'ellipsis-start' | 'ellipsis-end')[]>(() => {
  const total = totalPages.value
  const current = page.value

  if (total <= 7) return Array.from({ length: total }, (_, index) => index + 1)
  if (current <= 4) return [1, 2, 3, 4, 5, 'ellipsis-end', total]
  if (current >= total - 3) {
    return [1, 'ellipsis-start', total - 4, total - 3, total - 2, total - 1, total]
  }
  return [1, 'ellipsis-start', current - 1, current, current + 1, 'ellipsis-end', total]
})

const openDetail = (order: Order) => {
  detailId.value = order.id_pesanan
  detailOpen.value = true
}

const openAction = (order: Order) => {
  if (!canAct(order)) return
  actionTarget.value = order
  actionOpen.value = true
}

const openDelivery = (order: Order) => {
  if (!canAntar(order)) return
  deliveryTarget.value = order
  deliveryOpen.value = true
}

const openHandover = (order: Order) => {
  if (!canConfirmPickup(order)) return
  handoverTarget.value = order
  handoverOpen.value = true
}

const handleDeliveryCreated = async (message: string) => {
  successMessage.value = message
  await load()
}

const handleUpdated = (message: string) => {
  successMessage.value = message
}

const handleUpdatedAndReload = async (message: string) => {
  handleUpdated(message)
  await load()
}

let searchTimer: ReturnType<typeof setTimeout> | undefined

watch(search, () => {
  page.value = 1
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => void load(), 350)
})

watch([statusFilter, dateFrom, dateTo, dateRangeDays], () => {
  page.value = 1
  void load()
})

watch(
  view,
  () => {
    statusFilter.value = config.value.defaultStatus ?? 'all'
    page.value = 1
    void load()
  },
  { immediate: true },
)

onMounted(() => {
  void dashboard.load()
})

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
})
</script>

<template>
  <AdminLayout>
    <div class="space-y-4 md:space-y-6">
      <PageBreadcrumb :page-title="config.title" />

      <div
        class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-white/3"
      >
        <div>
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
            {{ config.title }}
          </h3>
          <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ config.subtitle }}</p>
        </div>
        <Badge :color="roleColor" size="sm" class="shrink-0">{{ roleLabel }}</Badge>
      </div>

      <p
        v-if="successMessage"
        role="status"
        class="rounded-xl border border-success-200 bg-success-50 px-5 py-3 text-sm text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-400"
      >
        {{ successMessage }}
      </p>

      <MetricsGrid v-if="view === 'summary'" :metrics="metrics" />

      <div
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3"
      >
        <div
          class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between lg:px-6"
        >
          <div class="w-full lg:max-w-sm">
            <InputGroup class="border-gray-300 dark:border-gray-700">
              <InputGroupAddon align="inline-start" class="ps-3.5">
                <SearchIcon class="size-5 text-gray-500 dark:text-gray-400" />
              </InputGroupAddon>
              <InputGroupInput
                v-model="search"
                type="search"
                placeholder="Cari nomor nota atau pelanggan..."
                class="text-sm"
                aria-label="Cari pesanan"
              />
            </InputGroup>
          </div>

          <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <Select v-model="statusFilter">
              <SelectTrigger class="w-full sm:w-48" aria-label="Filter status pesanan">
                <SelectValue placeholder="Semua status" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua status</SelectItem>
                <SelectItem
                  v-for="option in ORDER_STATUS_OPTIONS"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </SelectItem>
              </SelectContent>
            </Select>

            <Select v-model="dateRangeDays">
              <SelectTrigger class="w-full sm:w-44" aria-label="Rentang tanggal">
                <SelectValue placeholder="Semua" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="7">7 hari</SelectItem>
                <SelectItem value="15">15 hari</SelectItem>
                <SelectItem value="20">20 hari</SelectItem>
                <SelectItem value="30">30 hari</SelectItem>
              </SelectContent>
            </Select>

            <Input v-model="dateFrom" type="date" class="w-full sm:w-44" aria-label="Tanggal mulai" />
            <Input v-model="dateTo" type="date" class="w-full sm:w-44" aria-label="Tanggal akhir" />

            <Badge v-if="meta" color="gray" size="sm" class="shrink-0">
              {{ meta.total }} pekerjaan
            </Badge>
          </div>
        </div>

        <div
          v-if="loadError"
          role="alert"
          class="mx-5 mb-4 rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 lg:mx-6 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
          {{ loadError }}
          <button type="button" class="ms-2 font-medium underline" @click="load()">Coba lagi</button>
        </div>

        <div v-else>
          <div v-if="loading && orders.length === 0" class="px-6 py-12 text-center">
            <span class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
              <LoaderCircleIcon class="size-5 animate-spin" />
              Memuat pekerjaan…
            </span>
          </div>

          <div v-else-if="orders.length === 0" class="px-6 py-12 text-center">
            <span class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500">
              <InboxIcon class="size-6" />
            </span>
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ hasFilter ? 'Tidak ada pekerjaan yang cocok.' : 'Belum ada pekerjaan laundry.' }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
              {{ hasFilter ? 'Ubah kata kunci atau filter untuk melihat data lain.' : 'Pesanan baru akan muncul di sini.' }}
            </p>
          </div>

          <template v-else>
            <div class="space-y-3 p-4 sm:p-5 lg:hidden">
              <article
                v-for="order in orders"
                :key="order.id_pesanan"
                class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/3"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <button
                      type="button"
                      class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90 dark:hover:text-brand-400"
                      @click="openDetail(order)"
                    >
                      {{ order.kode_pesanan }}
                    </button>
                    <p class="mt-1 truncate text-sm text-gray-800 dark:text-white/90">{{ order.pelanggan.nama }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ order.pelanggan.no_hp }}</p>
                  </div>
                  <Badge :color="orderStatusColor(order.status_pesanan)" size="sm" class="shrink-0">
                    {{ orderStatusLabel(order.status_pesanan) }}
                  </Badge>
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                  <div class="min-w-0">
                    <dt class="text-gray-500 dark:text-gray-400">Layanan</dt>
                    <dd class="mt-0.5 truncate font-medium text-gray-800 dark:text-white/90">{{ serviceOf(order) }}</dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Jumlah</dt>
                    <dd class="mt-0.5 font-medium text-gray-800 dark:text-white/90">{{ quantityOf(order) }}</dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                    <dd class="mt-1">
                      <Badge :color="mainStatusColor(order.status_pesanan ?? 'menunggu')" size="sm">
                        {{ mainStatusLabel(order.status_pesanan ?? 'menunggu') }}
                      </Badge>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Masuk</dt>
                    <dd class="mt-0.5 text-gray-700 dark:text-gray-300">{{ formatDateTime(order.tanggal_masuk) }}</dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Estimasi</dt>
                    <dd class="mt-0.5 text-gray-700 dark:text-gray-300">{{ formatDateTime(order.estimasi_selesai) }}</dd>
                  </div>
                </dl>

                <div class="mt-4 grid grid-cols-1 gap-2 min-[380px]:grid-cols-[auto_1fr] min-[380px]:justify-end">
                  <Button variant="outline" size="sm" class="w-full min-[380px]:w-auto" @click="openDetail(order)">
                    Detail
                  </Button>
                  <Button v-if="canAct(order)" size="sm" class="w-full min-[380px]:w-auto" @click="openAction(order)">
                    {{ actionLabel(order) }}
                  </Button>
                  <Button
                    v-if="canAntar(order)"
                    size="sm"
                    class="w-full min-[380px]:w-auto"
                    @click="openDelivery(order)"
                  >
                    Antar
                  </Button>
                  <Button
                    v-if="canConfirmPickup(order)"
                    variant="outline"
                    size="sm"
                    class="w-full min-[380px]:w-auto"
                    @click="openHandover(order)"
                  >
                    Diambil
                  </Button>
                  <Badge
                    v-else-if="order.status_pesanan === 'dibatalkan'"
                    color="error"
                    size="sm"
                    class="justify-self-start min-[380px]:justify-self-end"
                  >
                    Dibatalkan
                  </Badge>
                </div>
              </article>
            </div>

            <div class="hidden max-w-full overflow-x-auto lg:block">
              <div class="min-w-6xl">
                <Table>
                  <TableHeader class="border-y border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
                    <TableRow>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">No. Nota</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Pelanggan</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Layanan</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Berat / Jumlah</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Masuk</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Estimasi</TableCell>
                      <TableCell is-header class="px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400">Status</TableCell>
                      <TableCell is-header class="w-64 px-5 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-400">Aksi</TableCell>
                    </TableRow>
                  </TableHeader>
                  <TableBody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <TableRow
                      v-for="order in orders"
                      :key="order.id_pesanan"
                      class="transition-colors hover:bg-gray-50/70 dark:hover:bg-white/2"
                    >
                      <TableCell class="px-5 py-4">
                        <button
                          type="button"
                          class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90 dark:hover:text-brand-400"
                          @click="openDetail(order)"
                        >
                          {{ order.kode_pesanan }}
                        </button>
                      </TableCell>
                      <TableCell class="px-5 py-4">
                        <p class="text-sm text-gray-800 dark:text-white/90">{{ order.pelanggan.nama }}</p>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ order.pelanggan.no_hp }}</p>
                      </TableCell>
                      <TableCell class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ serviceOf(order) }}</TableCell>
                      <TableCell class="px-5 py-4 text-sm whitespace-nowrap text-gray-600 dark:text-gray-300">{{ quantityOf(order) }}</TableCell>
                      <TableCell class="px-5 py-4">
                        <Badge :color="mainStatusColor(order.status_pesanan ?? 'menunggu')" size="sm">
                          {{ mainStatusLabel(order.status_pesanan ?? 'menunggu') }}
                        </Badge>
                      </TableCell>
                      <TableCell class="px-5 py-4 text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">{{ formatDateTime(order.tanggal_masuk) }}</TableCell>
                      <TableCell class="px-5 py-4 text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">{{ formatDateTime(order.estimasi_selesai) }}</TableCell>
                      <TableCell class="px-5 py-4">
                        <Badge :color="orderStatusColor(order.status_pesanan)" size="sm">
                          {{ orderStatusLabel(order.status_pesanan) }}
                        </Badge>
                      </TableCell>
                      <TableCell class="px-5 py-4">
                        <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                          <Button variant="outline" size="sm" class="min-w-20" @click="openDetail(order)">Detail</Button>
                          <Button v-if="canAct(order)" size="sm" class="min-w-32" @click="openAction(order)">
                            {{ actionLabel(order) }}
                          </Button>
                          <Button v-if="canAntar(order)" size="sm" class="min-w-20" @click="openDelivery(order)">
                            Antar
                          </Button>
                          <Button
                            v-if="canConfirmPickup(order)"
                            variant="outline"
                            size="sm"
                            class="min-w-20"
                            @click="openHandover(order)"
                          >
                            Diambil
                          </Button>
                          <Badge v-else-if="order.status_pesanan === 'dibatalkan'" color="error" size="sm">
                            Dibatalkan
                          </Badge>
                        </div>
                      </TableCell>
                    </TableRow>
                  </TableBody>
                </Table>
              </div>
            </div>
          </template>
        </div>

        <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between lg:px-6">
          <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ meta ? `Menampilkan ${orders.length} dari ${meta.total} pekerjaan` : '—' }}
          </p>
          <Pagination v-if="totalPages > 1" class="mx-0 w-auto justify-end">
            <PaginationContent>
              <PaginationItem>
                <PaginationPrevious
                  text="Sebelumnya"
                  size="sm"
                  :disabled="page <= 1 || loading"
                  @click="goToPage(page - 1)"
                />
              </PaginationItem>
              <PaginationItem v-for="item in paginationPages" :key="String(item)">
                <PaginationEllipsis v-if="typeof item === 'string'" class="size-9" />
                <PaginationLink
                  v-else
                  href="#"
                  size="sm"
                  :is-active="item === page"
                  :disabled="loading"
                  @click.prevent="goToPage(item)"
                >
                  {{ item }}
                </PaginationLink>
              </PaginationItem>
              <PaginationItem>
                <PaginationNext
                  text="Berikutnya"
                  size="sm"
                  :disabled="page >= totalPages || loading"
                  @click="goToPage(page + 1)"
                />
              </PaginationItem>
            </PaginationContent>
          </Pagination>
        </div>
      </div>
    </div>

    <ProcessDetailDialog
      v-model:open="detailOpen"
      :order-id="detailId"
      :can-update-status="canUpdateStatus"
      @updated="handleUpdated"
    />

    <UpdateOrderStatusDialog
      v-model:open="actionOpen"
      :order="actionTarget"
      :initial-status="actionTarget ? nextProcessOf(actionTarget) : null"
      :allowed-statuses="actionTarget && nextProcessOf(actionTarget) ? [nextProcessOf(actionTarget)!] : []"
      @updated="handleUpdated"
    />

    <UpdateOrderStatusDialog
      v-model:open="handoverOpen"
      :order="handoverTarget"
      initial-status="selesai"
      :allowed-statuses="['selesai']"
      @updated="handleUpdatedAndReload"
    />

    <CreateDeliveryDialog
      v-model:open="deliveryOpen"
      :order="deliveryTarget"
      @created="handleDeliveryCreated"
    />
  </AdminLayout>
</template>
