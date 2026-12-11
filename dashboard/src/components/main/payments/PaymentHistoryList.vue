<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { Badge } from '@/components/ui/badge'
import { paymentStatusColor, paymentStatusLabel, paymentTypeLabel } from '@/constants/payments'
import type { Payment } from '@/types/payment'
import { formatCurrency } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    payments: Payment[]
    showOrder?: boolean
  }>(),
  { showOrder: false },
)

const formatDateTime = (iso: string | null): string => {
  if (!iso) return '—'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso

  return new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}
</script>

<template>
  <!-- Mobile: kartu ringkas agar kolom tabel tidak terpotong -->
  <div class="divide-y divide-gray-100 md:hidden dark:divide-gray-800">
    <div
      v-if="props.payments.length === 0"
      class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400"
    >
      Belum ada riwayat pembayaran.
    </div>
    <div
      v-for="payment in props.payments"
      :key="`m-${payment.id_pembayaran}`"
      class="space-y-3 px-5 py-4"
    >
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <p class="truncate text-sm font-semibold text-gray-800 dark:text-white/90">
            {{ payment.kode_pembayaran }}
          </p>
          <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            {{ formatDateTime(payment.tanggal_pembayaran) }}
          </p>
        </div>
        <Badge :color="paymentStatusColor(payment.status_pembayaran)" size="sm">
          {{ paymentStatusLabel(payment.status_pembayaran) }}
        </Badge>
      </div>

      <p v-if="props.showOrder" class="text-xs text-gray-500 dark:text-gray-400">
        Pesanan:
        <RouterLink
          v-if="payment.kode_pesanan"
          :to="`/orders/${payment.id_pesanan}`"
          class="font-medium text-brand-500 hover:underline"
        >
          {{ payment.kode_pesanan }}
        </RouterLink>
        <span v-else>—</span>
        <span> · {{ payment.nama_pelanggan ?? '-' }}</span>
      </p>

      <dl class="grid grid-cols-3 gap-2 text-xs">
        <div>
          <dt class="text-gray-500 dark:text-gray-400">Metode</dt>
          <dd class="mt-0.5 text-gray-700 dark:text-gray-300">
            {{ payment.nama_metode ?? payment.kode_metode ?? '—' }}
          </dd>
        </div>
        <div>
          <dt class="text-gray-500 dark:text-gray-400">Jenis</dt>
          <dd class="mt-0.5 text-gray-700 dark:text-gray-300">
            {{ paymentTypeLabel(payment.jenis_pembayaran) }}
          </dd>
        </div>
        <div class="text-end">
          <dt class="text-gray-500 dark:text-gray-400">Jumlah</dt>
          <dd class="mt-0.5 font-semibold text-gray-800 dark:text-white/90">
            {{ formatCurrency(payment.jumlah_bayar) }}
          </dd>
        </div>
      </dl>

      <p class="text-xs text-gray-500 dark:text-gray-400">
        Dicatat oleh: {{ payment.nama_user ?? '—' }}
      </p>
      <p v-if="payment.catatan" class="text-xs break-words text-gray-500 dark:text-gray-400">
        {{ payment.catatan }}
      </p>
    </div>
  </div>

  <div class="hidden max-w-full overflow-x-auto md:block">
    <table class="w-full">
      <thead class="border-b border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-900">
        <tr>
          <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Kode / tanggal
          </th>
          <th v-if="props.showOrder" class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Pesanan
          </th>
          <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Metode
          </th>
          <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Jenis
          </th>
          <th class="px-5 py-3 text-end text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Jumlah
          </th>
          <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Status
          </th>
          <th class="px-5 py-3 text-start text-xs font-medium text-gray-500 lg:px-6 dark:text-gray-400">
            Dicatat oleh
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        <tr v-if="props.payments.length === 0">
          <td
            :colspan="props.showOrder ? 7 : 6"
            class="px-6 py-8 text-center text-sm text-gray-500 dark:text-gray-400"
          >
            Belum ada riwayat pembayaran.
          </td>
        </tr>
        <tr v-for="payment in props.payments" :key="payment.id_pembayaran">
          <td class="px-5 py-4 lg:px-6">
            <p class="text-sm font-medium whitespace-nowrap text-gray-800 dark:text-white/90">
              {{ payment.kode_pembayaran }}
            </p>
            <p class="mt-0.5 text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">
              {{ formatDateTime(payment.tanggal_pembayaran) }}
            </p>
          </td>
          <td v-if="props.showOrder" class="px-5 py-4 lg:px-6">
            <RouterLink
              v-if="payment.kode_pesanan"
              :to="`/orders/${payment.id_pesanan}`"
              class="text-sm font-medium text-gray-800 hover:text-brand-500 dark:text-white/90 dark:hover:text-brand-400"
            >
              {{ payment.kode_pesanan }}
            </RouterLink>
            <p v-else class="text-sm font-medium text-gray-800 dark:text-white/90">—</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
              {{ payment.nama_pelanggan ?? '-' }}
            </p>
          </td>
          <td class="px-5 py-4 text-sm text-gray-600 lg:px-6 dark:text-gray-300">
            {{ payment.nama_metode ?? payment.kode_metode ?? '—' }}
          </td>
          <td class="px-5 py-4 text-sm text-gray-600 lg:px-6 dark:text-gray-300">
            {{ paymentTypeLabel(payment.jenis_pembayaran) }}
          </td>
          <td class="px-5 py-4 text-end text-sm font-medium whitespace-nowrap text-gray-800 lg:px-6 dark:text-white/90">
            {{ formatCurrency(payment.jumlah_bayar) }}
          </td>
          <td class="px-5 py-4 lg:px-6">
            <Badge :color="paymentStatusColor(payment.status_pembayaran)" size="sm">
              {{ paymentStatusLabel(payment.status_pembayaran) }}
            </Badge>
            <p v-if="payment.catatan" class="mt-1 max-w-48 break-words text-xs text-gray-500 dark:text-gray-400">
              {{ payment.catatan }}
            </p>
          </td>
          <td class="px-5 py-4 text-sm text-gray-500 lg:px-6 dark:text-gray-400">
            {{ payment.nama_user ?? '—' }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
