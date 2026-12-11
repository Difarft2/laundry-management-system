<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Table, TableBody, TableCell, TableHeader, TableRow } from '@/components/ui/table'
import { employeeApi } from '@/services/employee'
import { useAuthStore } from '@/stores/auth'
import type { DailyRecapData } from '@/types/employee'
import { formatCurrency, formatDateTime } from '@/utils/format'
import { normalizeApiError } from '@/services/http'
import { CalendarIcon, LoaderCircleIcon, FileIcon, BanknoteUndoIcon, RegenerateIcon } from '@/icons/layout'

const todayStr = new Date().toISOString().slice(0, 10)
const selectedDate = ref(todayStr)
const loading = ref(false)
const error = ref<string | null>(null)
const recap = ref<DailyRecapData | null>(null)
const exporting = ref(false)
const auth = useAuthStore()

const exportExcel = async () => {
  exporting.value = true
  error.value = null
  try {
    const response = await employeeApi.exportDailyRecap(selectedDate.value)
    const disposition = String(response.headers?.['content-disposition'] ?? '')
    const filename = disposition.split('filename=')[1]?.replace(/["']/g, '').trim() || 'rekap-harian.xlsx'
    const blob = new Blob([response.data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = filename
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
  } catch (err) {
    // Jangan biarkan AxiosError menjadi unhandled promise rejection.
    // Tampilkan pesan yang informatif, termasuk kasus akses ditolak (403).
    const normalized = normalizeApiError(err)
    if (normalized.status === 403) {
      error.value = 'Anda tidak memiliki izin untuk mengekspor rekap harian. Hanya Owner yang dapat mengekspor.'
    } else {
      error.value = normalized.message
    }
  } finally {
    exporting.value = false
  }
}

const load = async () => {
  loading.value = true
  error.value = null
  try {
    recap.value = await employeeApi.getDailyRecap(selectedDate.value)
  } catch (err) {
    error.value = normalizeApiError(err).message
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void load()
})

watch(selectedDate, () => {
  void load()
})

const paymentStatusLabel = (status: string) => {
  switch (status) {
    case 'lunas':
      return 'Lunas'
    case 'belum_lunas':
      return 'Belum Lunas'
    case 'belum_bayar':
      return 'Belum Bayar'
    default:
      return status
  }
}

const orderStatusLabel = (status: string) => {
  switch (status) {
    case 'menunggu':
      return 'Menunggu'
    case 'diproses':
      return 'Diproses'
    case 'finishing':
      return 'Finishing'
    case 'siap_diambil':
      return 'Siap Diambil'
    case 'selesai':
      return 'Selesai'
    case 'dibatalkan':
      return 'Dibatalkan'
    default:
      return status
  }
}

const orderStatusColor = (status: string): 'success' | 'warning' | 'error' | 'gray' | 'info' => {
  switch (status) {
    case 'selesai':
      return 'success'
    case 'menunggu':
      return 'warning'
    case 'diproses':
    case 'finishing':
    case 'siap_diambil':
      return 'info'
    case 'dibatalkan':
      return 'error'
    default:
      return 'gray'
  }
}

const paymentStatusColor = (status: string): 'success' | 'warning' | 'error' | 'gray' => {
  switch (status) {
    case 'lunas':
      return 'success'
    case 'belum_lunas':
      return 'warning'
    case 'belum_bayar':
      return 'error'
    default:
      return 'gray'
  }
}

// Samakan alignment header dan isi tabel. Tanpa ini, <th> memakai default
// browser (center) sedangkan <td> rata kiri sehingga kolom terlihat bergeser.
const headerCellClass = 'px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400'
const bodyCellClass = 'px-4 py-4 align-top'
const tableHeaderClass =
  'border-y border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900'
const tableBodyClass = 'divide-y divide-gray-100 dark:divide-gray-800'
</script>

<template>
  <AdminLayout>
    <div class="space-y-6">
      <PageBreadcrumb page-title="Rekap Harian" />

      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3">
        <div>
          <h1 class="text-lg font-bold text-gray-900 dark:text-white">Rekap Harian KEUANGAN & Operasional</h1>
          <p class="text-sm text-gray-500 dark:text-gray-400">
            Laporan terpisah antara pesanan masuk dan penerimaan pembayaran harian.
          </p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative">
            <Input
              v-model="selectedDate"
              type="date"
              class="w-44"
              aria-label="Pilih tanggal rekap"
            />
          </div>
          <Button
            variant="outline"
            size="sm"
            :disabled="exporting || !auth.hasRole('owner')"
            @click="exportExcel"
          >
            <LoaderCircleIcon v-if="exporting" class="size-4 animate-spin" />
            <span v-else>Ekspor Excel</span>
          </Button>
          <Button variant="outline" size="sm" :disabled="loading || !auth.hasRole('owner')" @click="load">
            <RegenerateIcon :class="['size-4', loading && 'animate-spin']" />
            Muat ulang
          </Button>
        </div>
      </div>

      <p
        v-if="error"
        role="alert"
        class="rounded-xl border border-error-200 bg-error-50 px-5 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
      >
        {{ error }}
      </p>

      <div v-if="loading && !recap" class="flex justify-center py-16">
        <LoaderCircleIcon class="size-8 animate-spin text-brand-600" />
      </div>

      <template v-else-if="recap">
        <!-- ── RINGKASAN HARIAN ──────────────────────────────────────────── -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-white/3">
            <p class="text-xs text-gray-500 dark:text-gray-400">Pesanan Masuk</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ recap.summary?.orders_in ?? recap.orders.count }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Dibuat tanggal ini</p>
          </div>
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-white/3">
            <p class="text-xs text-gray-500 dark:text-gray-400">Uang Masuk</p>
            <p class="mt-1 text-2xl font-bold text-success-600 dark:text-success-400">{{ formatCurrency(recap.summary?.cash_in ?? recap.payments.total_penerimaan) }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Penerimaan tanggal ini</p>
          </div>
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-white/3">
            <p class="text-xs text-gray-500 dark:text-gray-400">Pesanan Selesai</p>
            <p class="mt-1 text-2xl font-bold text-success-600 dark:text-success-400">{{ recap.summary?.orders_done ?? recap.done_orders?.count ?? 0 }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Selesai tanggal ini</p>
          </div>
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-white/3">
            <p class="text-xs text-gray-500 dark:text-gray-400">Pesanan Menunggu</p>
            <p class="mt-1 text-2xl font-bold text-warning-600 dark:text-warning-400">{{ recap.summary?.orders_waiting ?? recap.waiting_orders?.count ?? 0 }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Masuk hari ini, belum diproses</p>
          </div>
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-white/3">
            <p class="text-xs text-gray-500 dark:text-gray-400">Belum Dibayar</p>
            <p class="mt-1 text-2xl font-bold text-error-600 dark:text-error-400">{{ recap.summary?.unpaid_orders ?? (recap.orders.status_counts.belum_bayar + recap.orders.status_counts.belum_lunas) }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Masuk hari ini, belum lunas</p>
          </div>
        </div>

        <!-- ── BAGIAN 1: PESANAN MASUK ───────────────────────────────────── -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3 space-y-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
              <div class="flex items-center gap-2">
                <FileIcon class="size-5 text-brand-600 dark:text-brand-400" />
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Pesanan Masuk</h2>
              </div>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Daftar pesanan berdasarkan tanggal dibuat pada {{ recap.date }}.
              </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
              <Badge color="gray" size="sm">Total: {{ recap.orders.count }} pesanan</Badge>
              <Badge color="error" size="sm">Belum Bayar: {{ recap.orders.status_counts.belum_bayar }}</Badge>
              <Badge color="warning" size="sm">Belum Lunas: {{ recap.orders.status_counts.belum_lunas }}</Badge>
              <Badge color="success" size="sm">Lunas: {{ recap.orders.status_counts.lunas }}</Badge>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/3">
              <p class="text-xs text-gray-500 dark:text-gray-400">Total Tagihan Pesanan</p>
              <p class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ formatCurrency(recap.orders.total_tagihan) }}</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/3">
              <p class="text-xs text-gray-500 dark:text-gray-400">Jumlah Dibayar (Teralokasi)</p>
              <p class="text-lg font-bold text-success-600 dark:text-success-400 mt-1">{{ formatCurrency(recap.orders.total_dibayar) }}</p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/3">
              <p class="text-xs text-gray-500 dark:text-gray-400">Sisa Tagihan</p>
              <p class="text-lg font-bold text-error-600 dark:text-error-400 mt-1">{{ formatCurrency(recap.orders.total_sisa) }}</p>
            </div>
          </div>

          <div v-if="recap.orders.items.length === 0" class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
            Tidak ada pesanan masuk pada tanggal ini.
          </div>

          <template v-else>
            <!-- Mobile: kartu ringkas agar tidak ada kolom yang terpotong -->
            <div class="space-y-3 md:hidden">
              <div
                v-for="order in recap.orders.items"
                :key="`m-${order.kode_pesanan}`"
                class="rounded-xl border border-gray-100 p-4 dark:border-gray-800"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ order.kode_pesanan }}</p>
                    <p class="mt-0.5 break-words text-xs text-gray-500 dark:text-gray-400">
                      {{ order.nama_pelanggan }} · {{ order.no_hp }}
                    </p>
                  </div>
                  <Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">
                    {{ paymentStatusLabel(order.status_pembayaran) }}
                  </Badge>
                </div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Total</dt>
                    <dd class="mt-0.5 font-medium text-gray-900 dark:text-white">
                      {{ formatCurrency(order.total_tagihan) }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Dibayar</dt>
                    <dd class="mt-0.5 text-success-600 dark:text-success-400">
                      {{ formatCurrency(order.jumlah_dibayar) }}
                    </dd>
                  </div>
                  <div class="text-end">
                    <dt class="text-gray-500 dark:text-gray-400">Sisa</dt>
                    <dd class="mt-0.5 font-medium text-error-600 dark:text-error-400">
                      {{ formatCurrency(order.sisa_tagihan) }}
                    </dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Desktop / tablet -->
            <div class="hidden overflow-x-auto md:block">
              <Table>
                <TableHeader :class="tableHeaderClass">
                  <TableRow>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Nomor Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Pelanggan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Total Tagihan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Jumlah Dibayar</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Sisa Tagihan</TableCell>
                  </TableRow>
                </TableHeader>
                <TableBody :class="tableBodyClass">
                  <TableRow v-for="order in recap.orders.items" :key="order.kode_pesanan">
                    <TableCell :class="[bodyCellClass, 'font-medium text-gray-900 dark:text-white']">{{ order.kode_pesanan }}</TableCell>
                    <TableCell :class="bodyCellClass">
                      <div class="font-medium text-gray-800 dark:text-white/90">{{ order.nama_pelanggan }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.no_hp }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass">
                      <Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">
                        {{ paymentStatusLabel(order.status_pembayaran) }}
                      </Badge>
                    </TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-medium text-gray-900 dark:text-white']">{{ formatCurrency(order.total_tagihan) }}</TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end text-success-600 dark:text-success-400']">{{ formatCurrency(order.jumlah_dibayar) }}</TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-medium text-error-600 dark:text-error-400']">{{ formatCurrency(order.sisa_tagihan) }}</TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </template>
        </div>

        <!-- ── BAGIAN 2: PEMBAYARAN DITERIMA ─────────────────────────────── -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3 space-y-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
              <div class="flex items-center gap-2">
                <BanknoteUndoIcon class="size-5 text-success-600 dark:text-success-400" />
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Pembayaran Diterima</h2>
              </div>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Transaksi pembayaran berhasil yang diterima pada {{ recap.date }}.
              </p>
            </div>
            <div class="flex items-center gap-2">
              <Badge color="success" size="sm">Total Penerimaan: {{ formatCurrency(recap.payments.total_penerimaan) }}</Badge>
              <Badge color="gray" size="sm">{{ recap.payments.count }} transaksi</Badge>
            </div>
          </div>

          <!-- Rincian sumber uang masuk -->
          <div class="space-y-2 mb-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Uang masuk dari mana saja</p>
            <div v-if="recap.payments.methods.length > 0" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div
                v-for="method in recap.payments.methods"
                :key="method.id_metode_pembayaran"
                class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/3"
              >
                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ method.nama_metode }}</p>
                <p class="text-lg font-bold text-success-600 dark:text-success-400 mt-1">{{ formatCurrency(method.total) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ method.jumlah_transaksi }} transaksi</p>
              </div>
            </div>
            <p v-else class="text-sm text-gray-500 dark:text-gray-400">Belum ada penerimaan pada tanggal ini.</p>
          </div>

          <div v-if="recap.payments.items.length === 0" class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
            Tidak ada pembayaran diterima pada tanggal ini.
          </div>

          <template v-else>
            <!-- Mobile: kartu ringkas agar tidak ada kolom yang terpotong -->
            <div class="space-y-3 md:hidden">
              <div
                v-for="payment in recap.payments.items"
                :key="`m-${payment.kode_pembayaran}`"
                class="rounded-xl border border-gray-100 p-4 dark:border-gray-800"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                      {{ payment.kode_pembayaran }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                      {{ formatDateTime(payment.tanggal_pembayaran) }}
                    </p>
                  </div>
                  <Badge color="gray" size="sm">{{ payment.nama_metode || '—' }}</Badge>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                  <div class="min-w-0">
                    <dt class="text-gray-500 dark:text-gray-400">Pesanan / pelanggan</dt>
                    <dd class="mt-0.5 break-words font-medium text-gray-800 dark:text-white/90">
                      {{ payment.kode_pesanan || '—' }} · {{ payment.nama_pelanggan || '—' }}
                    </dd>
                  </div>
                  <div>
                    <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
                    <dd class="mt-0.5 capitalize text-gray-700 dark:text-gray-300">
                      {{ payment.jenis_pembayaran }}
                    </dd>
                  </div>
                  <div class="col-span-2">
                    <dt class="text-gray-500 dark:text-gray-400">Jumlah diterima</dt>
                    <dd class="mt-0.5 text-base font-bold text-success-600 dark:text-success-400">
                      {{ formatCurrency(payment.jumlah) }}
                    </dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Desktop / tablet -->
            <div class="hidden overflow-x-auto md:block">
              <Table>
                <TableHeader :class="tableHeaderClass">
                  <TableRow>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Kode Pembayaran</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Nomor Pesanan / Pelanggan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Metode</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Jenis</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Jumlah Diterima</TableCell>
                  </TableRow>
                </TableHeader>
                <TableBody :class="tableBodyClass">
                  <TableRow v-for="payment in recap.payments.items" :key="payment.kode_pembayaran">
                    <TableCell :class="[bodyCellClass, 'font-medium text-gray-900 dark:text-white']">
                      <div>{{ payment.kode_pembayaran }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ formatDateTime(payment.tanggal_pembayaran) }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass">
                      <div class="font-medium text-gray-800 dark:text-white/90">{{ payment.kode_pesanan || '—' }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ payment.nama_pelanggan || '—' }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass">
                      <Badge color="gray" size="sm">{{ payment.nama_metode || '—' }}</Badge>
                    </TableCell>
                    <TableCell :class="[bodyCellClass, 'text-xs capitalize text-gray-700 dark:text-gray-300']">
                      {{ payment.jenis_pembayaran }}
                    </TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-bold text-success-600 dark:text-success-400']">
                      {{ formatCurrency(payment.jumlah) }}
                    </TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </template>
        </div>

        <!-- ── BAGIAN 3: PESANAN SELESAI ─────────────────────────────────── -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3 space-y-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
              <h2 class="text-base font-bold text-gray-900 dark:text-white">Pesanan Selesai</h2>
              <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pesanan yang selesai pada {{ recap.date }}.</p>
            </div>
            <Badge color="success" size="sm">Total: {{ recap.done_orders?.count ?? 0 }} pesanan</Badge>
          </div>

          <div v-if="!recap.done_orders?.items.length" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
            Tidak ada pesanan selesai pada tanggal ini.
          </div>
          <template v-else>
            <div class="space-y-3 md:hidden">
              <div v-for="order in recap.done_orders.items" :key="`done-m-${order.kode_pesanan}`" class="rounded-xl border border-gray-100 p-4 dark:border-gray-800">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ order.kode_pesanan }}</p>
                    <p class="mt-0.5 break-words text-xs text-gray-500 dark:text-gray-400">{{ order.nama_pelanggan }} · {{ order.no_hp }}</p>
                  </div>
                  <Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Total {{ formatCurrency(order.total_tagihan) }} · Sisa {{ formatCurrency(order.sisa_tagihan) }}</p>
              </div>
            </div>
            <div class="hidden overflow-x-auto md:block">
              <Table>
                <TableHeader :class="tableHeaderClass">
                  <TableRow>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Nomor Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Pelanggan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Bayar</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Sisa Tagihan</TableCell>
                  </TableRow>
                </TableHeader>
                <TableBody :class="tableBodyClass">
                  <TableRow v-for="order in recap.done_orders.items" :key="`done-${order.kode_pesanan}`">
                    <TableCell :class="[bodyCellClass, 'font-medium text-gray-900 dark:text-white']">{{ order.kode_pesanan }}</TableCell>
                    <TableCell :class="bodyCellClass">
                      <div class="font-medium text-gray-800 dark:text-white/90">{{ order.nama_pelanggan }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.no_hp }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="orderStatusColor(order.status_pesanan)" size="sm">{{ orderStatusLabel(order.status_pesanan) }}</Badge></TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge></TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-medium text-error-600 dark:text-error-400']">{{ formatCurrency(order.sisa_tagihan) }}</TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </template>
        </div>

        <!-- ── BAGIAN 4: PESANAN MENUNGGU ────────────────────────────────── -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3 space-y-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
              <h2 class="text-base font-bold text-gray-900 dark:text-white">Pesanan Menunggu</h2>
              <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pesanan masuk tanggal {{ recap.date }} yang masih menunggu diproses.</p>
            </div>
            <Badge color="warning" size="sm">Total: {{ recap.waiting_orders?.count ?? 0 }} pesanan</Badge>
          </div>

          <div v-if="!recap.waiting_orders?.items.length" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
            Tidak ada pesanan menunggu pada tanggal ini.
          </div>
          <template v-else>
            <div class="space-y-3 md:hidden">
              <div v-for="order in recap.waiting_orders.items" :key="`wait-m-${order.kode_pesanan}`" class="rounded-xl border border-gray-100 p-4 dark:border-gray-800">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ order.kode_pesanan }}</p>
                    <p class="mt-0.5 break-words text-xs text-gray-500 dark:text-gray-400">{{ order.nama_pelanggan }} · {{ order.no_hp }}</p>
                  </div>
                  <Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge>
                </div>
              </div>
            </div>
            <div class="hidden overflow-x-auto md:block">
              <Table>
                <TableHeader :class="tableHeaderClass">
                  <TableRow>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Nomor Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Pelanggan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Bayar</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Total Tagihan</TableCell>
                  </TableRow>
                </TableHeader>
                <TableBody :class="tableBodyClass">
                  <TableRow v-for="order in recap.waiting_orders.items" :key="`wait-${order.kode_pesanan}`">
                    <TableCell :class="[bodyCellClass, 'font-medium text-gray-900 dark:text-white']">{{ order.kode_pesanan }}</TableCell>
                    <TableCell :class="bodyCellClass">
                      <div class="font-medium text-gray-800 dark:text-white/90">{{ order.nama_pelanggan }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.no_hp }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="orderStatusColor(order.status_pesanan)" size="sm">{{ orderStatusLabel(order.status_pesanan) }}</Badge></TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge></TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-medium text-gray-900 dark:text-white']">{{ formatCurrency(order.total_tagihan) }}</TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </template>
        </div>

        <!-- ── BAGIAN 5: BELUM DIBAYAR ───────────────────────────────────── -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-white/3 space-y-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
              <h2 class="text-base font-bold text-gray-900 dark:text-white">Pesanan Belum Dibayar</h2>
              <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pesanan masuk tanggal {{ recap.date }} yang masih belum lunas.</p>
            </div>
            <Badge color="error" size="sm">Total: {{ recap.unpaid_orders?.count ?? 0 }} pesanan</Badge>
          </div>

          <div v-if="!recap.unpaid_orders?.items.length" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
            Tidak ada pesanan belum dibayar pada tanggal ini.
          </div>
          <template v-else>
            <div class="space-y-3 md:hidden">
              <div v-for="order in recap.unpaid_orders.items" :key="`unpaid-m-${order.kode_pesanan}`" class="rounded-xl border border-gray-100 p-4 dark:border-gray-800">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ order.kode_pesanan }}</p>
                    <p class="mt-0.5 break-words text-xs text-gray-500 dark:text-gray-400">{{ order.nama_pelanggan }} · {{ order.no_hp }}</p>
                  </div>
                  <Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge>
                </div>
                <p class="mt-2 text-xs font-medium text-error-600 dark:text-error-400">Sisa {{ formatCurrency(order.sisa_tagihan) }}</p>
              </div>
            </div>
            <div class="hidden overflow-x-auto md:block">
              <Table>
                <TableHeader :class="tableHeaderClass">
                  <TableRow>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Nomor Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Pelanggan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Pesanan</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-start']">Status Bayar</TableCell>
                    <TableCell is-header :class="[headerCellClass, 'text-end']">Sisa Tagihan</TableCell>
                  </TableRow>
                </TableHeader>
                <TableBody :class="tableBodyClass">
                  <TableRow v-for="order in recap.unpaid_orders.items" :key="`unpaid-${order.kode_pesanan}`">
                    <TableCell :class="[bodyCellClass, 'font-medium text-gray-900 dark:text-white']">{{ order.kode_pesanan }}</TableCell>
                    <TableCell :class="bodyCellClass">
                      <div class="font-medium text-gray-800 dark:text-white/90">{{ order.nama_pelanggan }}</div>
                      <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.no_hp }}</div>
                    </TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="orderStatusColor(order.status_pesanan)" size="sm">{{ orderStatusLabel(order.status_pesanan) }}</Badge></TableCell>
                    <TableCell :class="bodyCellClass"><Badge :color="paymentStatusColor(order.status_pembayaran)" size="sm">{{ paymentStatusLabel(order.status_pembayaran) }}</Badge></TableCell>
                    <TableCell :class="[bodyCellClass, 'text-end font-medium text-error-600 dark:text-error-400']">{{ formatCurrency(order.sisa_tagihan) }}</TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </template>
        </div>
      </template>
    </div>
  </AdminLayout>
</template>
