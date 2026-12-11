<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import DashboardHeader from '@/components/main/dashboard/laundry/DashboardHeader.vue'
import DailyActivity from '@/components/main/dashboard/laundry/DailyActivity.vue'
import LandingDeliveryRequests from '@/components/main/dashboard/laundry/LandingDeliveryRequests.vue'
import LaundryQueue from '@/components/main/dashboard/laundry/LaundryQueue.vue'
import PaymentBreakdown from '@/components/main/dashboard/laundry/PaymentBreakdown.vue'
import PickupRequests from '@/components/main/dashboard/laundry/PickupRequests.vue'
import RecentOrders from '@/components/main/dashboard/laundry/RecentOrders.vue'
import ScanOrderDialog from '@/components/main/orders/ScanOrderDialog.vue'
import {
  mapActivities,
  mapActivityStats,
  mapLandingRequests,
  mapOrders,
  mapPickupRequests,
  mapQueue,
} from '@/components/main/dashboard/laundry/mapping'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { useAutoRefresh } from '@/composables/useAutoRefresh'
import {
  AlertIcon,
  CameraIcon,
  CheckCircleIcon,
  ClockIcon,
  DollarIcon,
  InboxIcon,
  LoaderCircleIcon,
} from '@/icons/layout'
import { deliveryApi } from '@/services/delivery'
import type { DashboardMetricsApi } from '@/services/dashboard'
import { employeeApi } from '@/services/employee'
import { normalizeApiError } from '@/services/http'
import { ordersApi } from '@/services/orders'
import { paymentsApi } from '@/services/payments'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import type { EmployeeDashboardMetrics } from '@/types/employee'
import type { Order } from '@/types/order'
import type { Payment } from '@/types/payment'
import { formatCurrency, formatDateTime } from '@/utils/format'

const auth = useAuthStore()
const dashboard = useDashboardStore()
const role = computed(() => auth.role ?? 'karyawan')
const isKaryawan = computed(() => role.value === 'karyawan')

const scanOpen = ref(false)
const scanMessage = ref<string | null>(null)
const reviewMessage = ref<string | null>(null)
const reviewBusy = ref<number | null>(null)

const canViewPayments = computed(() => auth.hasPermission('payments.view'))
const canViewOrders = computed(() => auth.hasPermission('orders.view'))
const canViewLaundry = computed(() => auth.hasPermission('laundry.view'))
const canViewDelivery = computed(() => auth.hasPermission('delivery.view'))
const canCreateOrder = computed(() => auth.hasPermission('orders.create'))
const canUpdateStatus = computed(() => auth.hasPermission('orders.update-status'))
const canVerifyDelivery = computed(() => auth.hasPermission('delivery.verify'))

const loading = ref(false)
const error = ref<string | null>(null)
const metrics = ref<EmployeeDashboardMetrics | null>(null)

const PANEL_LIMIT = 5
const panelsLoading = ref(false)
const panelsError = ref<string | null>(null)
const unpaidOrders = ref<Order[]>([])
const recentPayments = ref<Payment[]>([])

const emptyMetrics: EmployeeDashboardMetrics = {
  date: '',
  orders_in_today: 0,
  orders_done_today: 0,
  active_order_burden: 0,
  payment_attention: 0,
  cash_in_today: 0,
}

const emptyDashboardMetrics: DashboardMetricsApi = {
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

const load = async () => {
  loading.value = true
  error.value = null
  try {
    metrics.value = await employeeApi.getDashboardMetrics()
  } catch {
    error.value = 'Gagal memuat indikator dashboard.'
  } finally {
    loading.value = false
  }
}

const loadPanels = async () => {
  panelsLoading.value = true
  panelsError.value = null

  try {
    // V1 belum menyediakan filter status pembayaran pada /orders, jadi ambil
    // beberapa halaman lalu saring pesanan yang masih memiliki sisa tagihan.
    const orders: Order[] = []
    let page = 1
    let lastPage = 1

    do {
      const response = await ordersApi.list({ per_page: 100, page })
      lastPage = response.meta?.last_page ?? 1

      for (const order of response.data) {
        if (order.status_pesanan !== 'dibatalkan' && Number(order.sisa_pembayaran) > 0) {
          orders.push(order)
        }
      }

      page += 1
    } while (orders.length < PANEL_LIMIT && page <= lastPage && page <= 5)

    unpaidOrders.value = orders.slice(0, PANEL_LIMIT)

    const payments = await paymentsApi.list({
      per_page: PANEL_LIMIT * 2,
      status_pembayaran: 'berhasil',
    })
    recentPayments.value = payments.data
      .filter((payment) => !payment.void_at)
      .slice(0, PANEL_LIMIT)
  } catch {
    panelsError.value = 'Sebagian ringkasan gagal dimuat.'
  } finally {
    panelsLoading.value = false
  }
}

const refreshAll = async (): Promise<void> => {
  await Promise.allSettled([load(), loadPanels(), dashboard.refresh()])
}

onMounted(() => {
  void refreshAll()
})

useAutoRefresh({
  intervalMs: 60_000,
  enabled: () => auth.isAuthenticated,
  refresh: refreshAll,
})

// Data dashboard lama (role-aware) untuk antrean, aktivitas, pesanan terbaru,
// dan antar-jemput. Tetap dipakai agar dashboard Karyawan tidak kehilangan
// bagian operasional yang sudah ada sebelumnya.
const payload = computed(() => dashboard.data?.data ?? null)
const activityStats = computed(() =>
  mapActivityStats(payload.value?.metrics ?? emptyDashboardMetrics, role.value),
)
const activities = computed(() => mapActivities(payload.value?.recent.activities ?? []))
const orders = computed(() => mapOrders(payload.value?.recent.orders ?? []))
const queue = computed(() =>
  mapQueue(payload.value?.laundry.queue ?? [], payload.value?.metrics ?? emptyDashboardMetrics),
)
const pickupRequests = computed(() => mapPickupRequests(payload.value?.delivery.pickup_requests ?? []))
const landingRequests = computed(() => mapLandingRequests(payload.value?.delivery.landing_requests ?? []))

const activityTitle = computed(() =>
  isKaryawan.value ? 'Aktivitas Proses Laundry' : 'Ringkasan Aktivitas Hari Ini',
)
const activitySubtitle = computed(() =>
  isKaryawan.value
    ? 'Perubahan tahapan yang baru terjadi.'
    : 'Perubahan terbaru pada operasional laundry.',
)

const reviewLandingRequest = async (id: number, action: 'verify' | 'reject'): Promise<void> => {
  reviewBusy.value = id
  reviewMessage.value = null

  try {
    const task = action === 'verify'
      ? await deliveryApi.verify(id)
      : await deliveryApi.reject(id)

    reviewMessage.value = action === 'verify'
      ? `Permintaan ${task.id_antar_jemput} diverifikasi. Silakan tugaskan kurir.`
      : `Permintaan ${task.id_antar_jemput} ditolak.`

    await dashboard.refresh()
  } catch (requestError) {
    reviewMessage.value = normalizeApiError(requestError).message
  } finally {
    reviewBusy.value = null
  }
}
</script>

<template>
  <AdminLayout>
    <div class="space-y-4 md:space-y-6">
      <DashboardHeader :role="role" :name="auth.user?.name ?? 'Pengguna'" />

      <p
        v-if="error"
        role="alert"
        class="rounded-xl border border-error-200 bg-error-50 px-5 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
      >
        {{ error }}
      </p>

      <p
        v-if="dashboard.error"
        role="alert"
        class="rounded-xl border border-error-200 bg-error-50 px-5 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
      >
        {{ dashboard.error }}
        <button type="button" class="ms-2 font-medium underline" @click="dashboard.refresh()">
          Muat ulang
        </button>
      </p>

      <!-- Hanya karyawan yang dapat membuat pesanan. -->
      <div
        v-if="isKaryawan && canCreateOrder"
        class="flex flex-col gap-3 rounded-2xl border border-brand-200 bg-brand-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-brand-500/20 dark:bg-brand-500/10"
      >
        <div>
          <p class="text-sm font-semibold text-brand-700 dark:text-brand-300">
            Buat pesanan laundry baru
          </p>
          <p class="mt-0.5 text-xs text-brand-600/80 dark:text-brand-300/70">
            Pencatatan pesanan pelanggan adalah tugas operasional karyawan.
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <Button v-if="canUpdateStatus" variant="outline" class="shrink-0" @click="scanOpen = true">
            <CameraIcon class="size-4" />
            Scan QR pesanan
          </Button>
          <Button as-child class="shrink-0">
            <RouterLink to="/orders?create=1">Buat pesanan</RouterLink>
          </Button>
        </div>
      </div>

      <p
        v-if="scanMessage"
        role="status"
        class="rounded-xl border border-success-200 bg-success-50 px-5 py-3 text-sm text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-400"
      >
        {{ scanMessage }}
      </p>

      <p
        v-if="reviewMessage"
        role="status"
        class="rounded-xl border border-brand-200 bg-brand-50 px-5 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
      >
        {{ reviewMessage }}
      </p>

      <div v-if="loading && !metrics" class="flex justify-center py-16">
        <LoaderCircleIcon class="size-8 animate-spin text-brand-600" />
      </div>

      <template v-if="metrics">
        <!-- Indikator Utama -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
          <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
              <CardTitle class="text-xs font-medium">Pesanan Masuk Hari Ini</CardTitle>
              <InboxIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            </CardHeader>
            <CardContent>
              <CardTitle class="text-2xl font-bold">{{ metrics.orders_in_today }}</CardTitle>
              <CardDescription>Pesanan baru dibuat hari ini</CardDescription>
            </CardContent>
          </Card>

          <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
              <CardTitle class="text-xs font-medium">Pesanan Selesai Hari Ini</CardTitle>
              <CheckCircleIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            </CardHeader>
            <CardContent>
              <CardTitle class="text-2xl font-bold text-success-600 dark:text-success-400">{{ metrics.orders_done_today }}</CardTitle>
              <CardDescription>Pesanan sudah selesai hari ini</CardDescription>
            </CardContent>
          </Card>

          <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
              <CardTitle class="text-xs font-medium">Beban Pesanan Aktif</CardTitle>
              <ClockIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            </CardHeader>
            <CardContent>
              <CardTitle class="text-2xl font-bold text-warning-600 dark:text-warning-400">{{ metrics.active_order_burden }}</CardTitle>
              <CardDescription>Pesanan masih berjalan</CardDescription>
            </CardContent>
          </Card>

          <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
              <CardTitle class="text-xs font-medium">Perhatian Pembayaran</CardTitle>
              <AlertIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            </CardHeader>
            <CardContent>
              <CardTitle class="text-2xl font-bold text-error-600 dark:text-error-400">{{ metrics.payment_attention }}</CardTitle>
              <CardDescription>Pesanan belum lunas</CardDescription>
            </CardContent>
          </Card>

          <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
              <CardTitle class="text-xs font-medium">Uang Masuk Hari Ini</CardTitle>
              <DollarIcon class="h-4 w-4 text-gray-500 dark:text-gray-400" />
            </CardHeader>
            <CardContent>
              <CardTitle class="text-2xl font-bold text-success-600 dark:text-success-400">{{ formatCurrency(metrics.cash_in_today) }}</CardTitle>
              <CardDescription>Penerimaan uang (amount_applied)</CardDescription>
            </CardContent>
          </Card>
        </div>
      </template>

      <!-- Ringkasan operasional: tagihan tertunda & penerimaan terakhir -->
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader class="flex flex-row items-start justify-between gap-3 pb-2">
            <div>
              <CardTitle class="text-sm font-semibold">Pesanan Belum Lunas</CardTitle>
              <CardDescription>Prioritas penagihan dari pesanan terbaru.</CardDescription>
            </div>
            <RouterLink to="/pembayaran" class="text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">
              Lihat semua
            </RouterLink>
          </CardHeader>
          <CardContent>
            <div v-if="panelsLoading" class="flex justify-center py-6">
              <LoaderCircleIcon class="size-5 animate-spin text-brand-600" />
            </div>
            <p v-else-if="panelsError" class="text-sm text-error-600 dark:text-error-400">{{ panelsError }}</p>
            <p v-else-if="!unpaidOrders.length" class="py-4 text-sm text-gray-500 dark:text-gray-400">
              Tidak ada pesanan yang menunggu pembayaran.
            </p>
            <ul v-else class="divide-y divide-gray-100 dark:divide-gray-800">
              <li v-for="order in unpaidOrders" :key="order.id_pesanan" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                <div class="min-w-0">
                  <p class="truncate text-sm font-medium text-gray-800 dark:text-white/90">{{ order.kode_pesanan }}</p>
                  <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                    {{ order.pelanggan?.nama || 'Pelanggan' }} · {{ formatDateTime(order.tanggal_masuk) }}
                  </p>
                </div>
                <div class="shrink-0 text-right">
                  <p class="text-sm font-semibold text-error-600 dark:text-error-400">{{ formatCurrency(order.sisa_pembayaran) }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-400">dari {{ formatCurrency(order.total_harga) }}</p>
                </div>
              </li>
            </ul>
          </CardContent>
        </Card>

        <Card>
          <CardHeader class="flex flex-row items-start justify-between gap-3 pb-2">
            <div>
              <CardTitle class="text-sm font-semibold">Pembayaran Terbaru</CardTitle>
              <CardDescription>Penerimaan terakhir yang tercatat.</CardDescription>
            </div>
            <RouterLink to="/payments" class="text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">
              Lihat semua
            </RouterLink>
          </CardHeader>
          <CardContent>
            <div v-if="panelsLoading" class="flex justify-center py-6">
              <LoaderCircleIcon class="size-5 animate-spin text-brand-600" />
            </div>
            <p v-else-if="panelsError" class="text-sm text-error-600 dark:text-error-400">{{ panelsError }}</p>
            <p v-else-if="!recentPayments.length" class="py-4 text-sm text-gray-500 dark:text-gray-400">
              Belum ada pembayaran yang diterima.
            </p>
            <ul v-else class="divide-y divide-gray-100 dark:divide-gray-800">
              <li v-for="payment in recentPayments" :key="payment.id_pembayaran" class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                <div class="min-w-0">
                  <p class="truncate text-sm font-medium text-gray-800 dark:text-white/90">{{ payment.kode_pesanan || payment.kode_pembayaran }}</p>
                  <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                    {{ payment.nama_pelanggan || 'Pelanggan' }} · {{ payment.nama_metode || 'Metode' }}
                  </p>
                </div>
                <div class="shrink-0 text-right">
                  <p class="text-sm font-semibold text-success-600 dark:text-success-400">{{ formatCurrency(payment.amount_applied) }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-400">{{ formatDateTime(payment.tanggal_pembayaran) }}</p>
                </div>
              </li>
            </ul>
          </CardContent>
        </Card>
      </div>

      <!-- Bagian dashboard lama yang dilengkapi kembali. -->
      <LandingDeliveryRequests
        v-if="canVerifyDelivery && landingRequests.length > 0"
        :requests="landingRequests"
        :loading="dashboard.loading"
        :error="dashboard.error"
        :busy-id="reviewBusy"
        @verify="reviewLandingRequest($event, 'verify')"
        @reject="reviewLandingRequest($event, 'reject')"
      />

      <div class="grid grid-cols-12 gap-4 md:gap-6">
        <div v-if="canViewLaundry" class="col-span-12 xl:col-span-8">
          <LaundryQueue
            :summary="queue.summary"
            :items="queue.items"
            :notes="queue.notes"
            :loading="dashboard.loading"
            :error="dashboard.error"
          />
        </div>
        <div class="col-span-12 xl:col-span-4">
          <DailyActivity
            fill
            :title="activityTitle"
            :subtitle="activitySubtitle"
            :stats="activityStats"
            :activities="activities"
          />
        </div>
      </div>

      <RecentOrders
        v-if="canViewOrders"
        :orders="orders"
        :loading="dashboard.loading"
        :error="dashboard.error"
      />

      <div v-if="canViewDelivery" class="grid grid-cols-12 gap-4 md:gap-6">
        <div v-if="canViewDelivery" class="col-span-12 xl:col-span-12">
          <PickupRequests :requests="pickupRequests" />
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-3">
        <Button variant="outline" size="sm" @click="refreshAll">
          Muat ulang
        </Button>
        <Button as-child size="sm">
          <RouterLink to="/keuangan/rekap-harian">Lihat Rekap Harian</RouterLink>
        </Button>
      </div>

      <ScanOrderDialog
        v-model:open="scanOpen"
        @status-updated="scanMessage = $event"
      />
    </div>
  </AdminLayout>
</template>
