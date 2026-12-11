<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import RecordPaymentDialog from '@/components/main/payments/RecordPaymentDialog.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import {
  DollarIcon,
  InboxIcon,
  LoaderCircleIcon,
  RegenerateIcon,
  SearchIcon,
  XIcon,
} from '@/icons/layout'
import { ORDER_STATUS_OPTIONS } from '@/constants/orders'
import { useAuthStore } from '@/stores/auth'
import { normalizeApiError } from '@/services/http'
import { ordersApi } from '@/services/orders'
import type { Order, OrderStatus } from '@/types/order'
import { formatCurrency, formatDateTime } from '@/utils/format'

const PER_PAGE = 100
const PAGE_SIZE = 15

const auth = useAuthStore()

const loading = ref(false)
const error = ref<string | null>(null)
const successMessage = ref<string | null>(null)
const orders = ref<Order[]>([])
const search = ref('')
const statusFilter = ref<OrderStatus | 'all'>('all')
const page = ref(1)

const paymentOpen = ref(false)
const paymentTarget = ref<Order | null>(null)

const statusLabel = (status: string): string =>
  ORDER_STATUS_OPTIONS.find((option) => option.value === status)?.label ?? status

const statusColor = (status: string) =>
  ORDER_STATUS_OPTIONS.find((option) => option.value === status)?.color ?? 'gray'

/**
 * Hanya pesanan yang masih memiliki sisa tagihan dan tidak dibatalkan.
 * Filter dilakukan di klien karena endpoint V1 belum menyediakan filter
 * status pembayaran; API & business logic V1 tidak diubah.
 */
const outstanding = computed(() =>
  orders.value
    .filter((order) => order.status_pesanan !== 'dibatalkan' && Number(order.sisa_pembayaran) > 0)
    .filter((order) => (statusFilter.value === 'all' ? true : order.status_pesanan === statusFilter.value)),
)

const totalPages = computed(() => Math.max(1, Math.ceil(outstanding.value.length / PAGE_SIZE)))
const paged = computed(() => {
  const start = (page.value - 1) * PAGE_SIZE
  return outstanding.value.slice(start, start + PAGE_SIZE)
})
const totalSisa = computed(() =>
  outstanding.value.reduce((total, order) => total + Number(order.sisa_pembayaran), 0),
)

/**
 * Ambil seluruh halaman pesanan agar pesanan belum lunas yang berada di
 * halaman mana pun tetap terdeteksi. Endpoint V1 membatasi `per_page` ke 100
 * dan belum menyediakan filter status pembayaran, sehingga filter sisa
 * tagihan tetap dilakukan di klien tanpa mengubah API/business logic V1.
 */
const FETCH_BATCH = 5

const load = async () => {
  loading.value = true
  error.value = null
  try {
    const keyword = search.value.trim() || undefined
    const first = await ordersApi.list({ search: keyword, per_page: PER_PAGE, page: 1 })
    const all: Order[] = [...first.data]

    const lastPage = first.meta?.last_page ?? 1
    const remaining = Array.from({ length: Math.max(0, lastPage - 1) }, (_, index) => index + 2)
    for (let index = 0; index < remaining.length; index += FETCH_BATCH) {
      const batch = remaining.slice(index, index + FETCH_BATCH)
      const results = await Promise.all(
        batch.map((pageNumber) =>
          ordersApi.list({ search: keyword, per_page: PER_PAGE, page: pageNumber }),
        ),
      )
      for (const result of results) all.push(...result.data)
    }

    orders.value = all
    if (page.value > totalPages.value) page.value = totalPages.value
  } catch (err) {
    error.value = normalizeApiError(err).message
  } finally {
    loading.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  page.value = 1
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => void load(), 350)
})

watch(statusFilter, () => {
  page.value = 1
})

const goToPage = (next: number) => {
  if (next < 1 || next > totalPages.value || next === page.value) return
  page.value = next
}

const resetFilter = () => {
  search.value = ''
  statusFilter.value = 'all'
  page.value = 1
  void load()
}

const canRecordPayment = computed(() => auth.hasPermission('payments.create'))

const openPayment = (order: Order) => {
  paymentTarget.value = order
  paymentOpen.value = true
}

const onPaymentSaved = async (message: string) => {
  successMessage.value = message
  await load()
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

onMounted(() => {
  void load()
})
</script>

<template>
  <AdminLayout>
    <div class="min-w-0 space-y-4">
      <PageBreadcrumb page-title="Pembayaran" />

      <div
        v-if="successMessage"
        role="status"
        class="rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-400"
      >
        {{ successMessage }}
        <button type="button" class="ms-2 font-medium underline" @click="successMessage = null">
          Tutup
        </button>
      </div>

      <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-800 dark:bg-white/3">
          <p class="text-xs text-gray-500 dark:text-gray-400">Pesanan belum lunas</p>
          <p class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">{{ outstanding.length }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-800 dark:bg-white/3">
          <p class="text-xs text-gray-500 dark:text-gray-400">Total sisa tagihan</p>
          <p class="mt-1 text-lg font-bold text-warning-600 dark:text-warning-400">
            {{ formatCurrency(totalSisa) }}
          </p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-800 dark:bg-white/3">
          <p class="text-xs text-gray-500 dark:text-gray-400">Ditampilkan</p>
          <p class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
            {{ paged.length }} / {{ outstanding.length }}
          </p>
        </div>
      </div>

      <div class="min-w-0 overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between lg:px-6">
          <div class="w-full lg:max-w-xs">
            <InputGroup class="border-gray-300 dark:border-gray-700">
              <InputGroupAddon align="inline-start" class="ps-3.5">
                <SearchIcon class="size-5 text-gray-500 dark:text-gray-400" />
              </InputGroupAddon>
              <InputGroupInput
                v-model="search"
                placeholder="Cari kode pesanan / pelanggan"
                aria-label="Cari pesanan belum lunas"
              />
            </InputGroup>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <Select v-model="statusFilter">
              <SelectTrigger class="w-full min-w-40 sm:w-auto" aria-label="Filter status pesanan">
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

            <Button variant="outline" size="sm" :disabled="loading" @click="load">
              <RegenerateIcon :class="['size-4', loading && 'animate-spin']" />
              Muat ulang
            </Button>

            <button
              v-if="search || statusFilter !== 'all'"
              type="button"
              class="inline-flex items-center gap-1 rounded-lg px-2 text-xs font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"
              @click="resetFilter"
            >
              <XIcon class="size-4" />
              Reset
            </button>
          </div>
        </div>

        <div
          v-if="error"
          role="alert"
          class="mx-5 mb-4 rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 lg:mx-6"
        >
          {{ error }}
          <button type="button" class="ms-2 font-medium underline" @click="load">Coba lagi</button>
        </div>

        <div
          v-if="loading"
          class="flex items-center justify-center gap-2 px-6 py-16 text-sm text-gray-500 dark:text-gray-400"
        >
          <LoaderCircleIcon class="size-5 animate-spin" />
          Memuat pesanan belum lunas...
        </div>

        <div v-else class="border-t border-gray-100 dark:border-gray-800">
          <div v-if="paged.length === 0" class="px-6 py-16 text-center">
            <InboxIcon class="mx-auto size-10 text-gray-300 dark:text-gray-600" />
            <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">
              {{ search || statusFilter !== 'all' ? 'Tidak ada pesanan yang cocok.' : 'Semua pesanan sudah lunas.' }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
              Pembayaran dapat dicatat dari pesanan yang masih memiliki sisa tagihan.
            </p>
          </div>

          <template v-else>
            <!-- Mobile: kartu ringkas agar tidak perlu scroll horizontal -->
            <div class="divide-y divide-gray-100 md:hidden dark:divide-gray-800">
              <div v-for="order in paged" :key="`m-${order.id_pesanan}`" class="space-y-3 px-5 py-4">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <RouterLink
                      :to="`/orders/${order.id_pesanan}`"
                      class="text-sm font-semibold text-gray-800 hover:text-brand-500 dark:text-white/90 dark:hover:text-brand-400"
                    >
                      {{ order.kode_pesanan }}
                    </RouterLink>
                    <p class="mt-0.5 wrap-break-word text-xs text-gray-500 dark:text-gray-400">
                      {{ order.pelanggan?.nama ?? '—' }} · {{ order.pelanggan?.no_hp ?? '—' }}
                    </p>
                  </div>
                  <Badge :color="statusColor(order.status_pesanan)" size="sm">
                    {{ statusLabel(order.status_pesanan) }}
                  </Badge>
                </div>
                <dl class="grid grid-cols-3 gap-2 text-xs">
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="mt-0.5 font-medium text-gray-700 dark:text-gray-300">
                      {{ formatCurrency(order.total_harga) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Terbayar</dt>
                    <dd class="mt-0.5 font-medium text-success-600 dark:text-success-400">
                      {{ formatCurrency(order.total_terbayar) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Sisa</dt>
                    <dd class="mt-0.5 font-semibold text-warning-600 dark:text-warning-400">
                      {{ formatCurrency(order.sisa_pembayaran) }}
                    </dd>
                  </div>
                </dl>
                <Button v-if="canRecordPayment" class="w-full" size="sm" @click="openPayment(order)">
                  <DollarIcon class="size-4" />
                  Catat bayar
                </Button>
                <p v-else class="text-xs text-gray-400 dark:text-gray-500">Lihat detail pesanan untuk riwayat pembayaran.</p>
              </div>
            </div>

            <!-- Desktop / tablet -->
            <div class="hidden max-w-full overflow-x-auto md:block">
              <table class="w-full min-w-190">
              <thead class="border-b border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
                <tr>
                  <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Pesanan / pelanggan
                  </th>
                  <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Status
                  </th>
                  <th class="px-5 py-3 text-end text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Total
                  </th>
                  <th class="px-5 py-3 text-end text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Terbayar
                  </th>
                  <th class="px-5 py-3 text-end text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Sisa
                  </th>
                  <th class="px-5 py-3 text-end text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
                    Aksi
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="order in paged" :key="order.id_pesanan">
                  <td class="px-5 py-4 lg:px-6">
                    <RouterLink
                      :to="`/orders/${order.id_pesanan}`"
                      class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90 dark:hover:text-brand-400"
                    >
                      {{ order.kode_pesanan }}
                    </RouterLink>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                      {{ order.pelanggan?.nama ?? '—' }} · {{ order.pelanggan?.no_hp ?? '—' }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">
                      Masuk {{ formatDateTime(order.tanggal_masuk) }}
                    </p>
                  </td>
                  <td class="px-5 py-4 lg:px-6">
                    <Badge :color="statusColor(order.status_pesanan)" size="sm">
                      {{ statusLabel(order.status_pesanan) }}
                    </Badge>
                  </td>
                  <td class="px-5 py-4 text-end text-sm whitespace-nowrap text-gray-700 lg:px-6 dark:text-gray-300">
                    {{ formatCurrency(order.total_harga) }}
                  </td>
                  <td class="px-5 py-4 text-end text-sm whitespace-nowrap text-success-600 lg:px-6 dark:text-success-400">
                    {{ formatCurrency(order.total_terbayar) }}
                  </td>
                  <td class="px-5 py-4 text-end text-sm font-semibold whitespace-nowrap text-warning-600 lg:px-6 dark:text-warning-400">
                    {{ formatCurrency(order.sisa_pembayaran) }}
                  </td>
                  <td class="px-5 py-4 text-end lg:px-6">
                    <Button v-if="canRecordPayment" size="sm" @click="openPayment(order)">
                      <DollarIcon class="size-4" />
                      Catat bayar
                    </Button>
                    <span v-else class="text-xs text-gray-400 dark:text-gray-500">Hanya lihat</span>
                  </td>
                </tr>
              </tbody>
            </table>
            </div>
          </template>
        </div>

        <div
          class="flex flex-col gap-4 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between lg:px-6 dark:border-gray-800"
        >
          <p class="text-xs text-gray-500 dark:text-gray-400">
            <template v-if="outstanding.length > 0">
              Menampilkan {{ (page - 1) * PAGE_SIZE + 1 }}–{{ Math.min(page * PAGE_SIZE, outstanding.length) }}
              dari {{ outstanding.length }} pesanan belum lunas
            </template>
            <template v-else>Tidak ada data untuk ditampilkan</template>
          </p>

          <div v-if="totalPages > 1" class="flex flex-wrap items-center gap-1">
            <button
              type="button"
              class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-600 disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
              :disabled="page <= 1"
              @click="goToPage(page - 1)"
            >
              Sebelumnya
            </button>
            <button
              v-for="item in paginationPages"
              :key="String(item)"
              type="button"
              class="min-w-8 rounded-lg px-2 py-1.5 text-xs font-medium"
              :class="item === page ? 'bg-brand-500 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
              :disabled="typeof item === 'string'"
              @click="typeof item === 'number' && goToPage(item)"
            >
              {{ typeof item === 'string' ? '…' : item }}
            </button>
            <button
              type="button"
              class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-600 disabled:opacity-50 dark:border-gray-700 dark:text-gray-300"
              :disabled="page >= totalPages"
              @click="goToPage(page + 1)"
            >
              Berikutnya
            </button>
          </div>
        </div>
      </div>

      <RecordPaymentDialog
        v-model:open="paymentOpen"
        :order="paymentTarget"
        @saved="onPaymentSaved"
      />
    </div>
  </AdminLayout>
</template>
