<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { LoaderCircleIcon, PrinterIcon, WhatsappIcon } from '@/icons/layout'
import { normalizeApiError } from '@/services/http'
import { ordersApi } from '@/services/orders'
import { printInvoiceBlob } from '@/utils/order-invoice'

interface InvoiceOrderReference {
  id_pesanan: number
  kode_pesanan: string
}

const props = defineProps<{
  open: boolean
  order: InvoiceOrderReference | null
}>()

const emit = defineEmits<{
  (e: 'update:open', open: boolean): void
}>()

const loading = ref(false)
const printing = ref(false)
const sending = ref(false)
const error = ref<string | null>(null)
const actionError = ref<string | null>(null)
const sendError = ref<string | null>(null)
const sendSuccess = ref<string | null>(null)
const invoiceBlob = ref<Blob | null>(null)
const invoiceUrl = ref<string | null>(null)

let requestId = 0

const revokeInvoiceUrl = () => {
  if (invoiceUrl.value) {
    URL.revokeObjectURL(invoiceUrl.value)
    invoiceUrl.value = null
  }
}

const reset = () => {
  requestId += 1
  revokeInvoiceUrl()
  invoiceBlob.value = null
  sendError.value = null
  sendSuccess.value = null
  sending.value = false
  actionError.value = null
  error.value = null
  loading.value = false
  printing.value = false
}

const load = async (): Promise<void> => {
  const order = props.order
  if (!order) return

  const currentRequest = ++requestId
  revokeInvoiceUrl()
  invoiceBlob.value = null
  sendError.value = null
  sendSuccess.value = null
  actionError.value = null
  error.value = null
  loading.value = true

  try {
    const invoiceBlobResult = await ordersApi.invoice(order.id_pesanan)

    if (currentRequest !== requestId) return

    invoiceBlob.value = invoiceBlobResult
    invoiceUrl.value = URL.createObjectURL(invoiceBlobResult)
  } catch (invoiceError) {
    if (currentRequest !== requestId) return
    error.value = normalizeApiError(invoiceError).message
  } finally {
    if (currentRequest === requestId) {
      loading.value = false
    }
  }
}

watch(
  () => [props.open, props.order?.id_pesanan] as const,
  ([open]) => {
    if (open) {
      void load()
    } else {
      reset()
    }
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  requestId += 1
  revokeInvoiceUrl()
})

const close = () => emit('update:open', false)

const sendWhatsApp = async (): Promise<void> => {
  const order = props.order

  // Mencegah double-click/request bersamaan. Tombol tetap tersedia setelah
  // berhasil agar karyawan bisa mengirim ulang bila diperlukan.
  if (!order || sending.value) return

  sending.value = true
  sendError.value = null
  sendSuccess.value = null

  try {
    const response = await ordersApi.sendInvoiceWhatsapp(order.id_pesanan)
    sendSuccess.value = response.message || 'Invoice berhasil dikirim ke WhatsApp pelanggan.'
  } catch (sendFailure) {
    sendError.value = normalizeApiError(sendFailure).message
  } finally {
    sending.value = false
  }
}

const printInvoice = async (): Promise<void> => {
  const order = props.order
  const blob = invoiceBlob.value

  if (!order || !blob || printing.value) return

  printing.value = true
  actionError.value = null

  try {
    await printInvoiceBlob(blob, order.kode_pesanan)
  } catch (printError) {
    actionError.value = normalizeApiError(printError).message
  } finally {
    printing.value = false
  }
}
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent
      class="max-h-[92vh] max-w-[calc(100%-1rem)] overflow-y-auto sm:max-w-2xl"
    >
      <DialogHeader class="gap-1 pe-10 text-start">
        <DialogTitle class="text-lg font-semibold text-gray-800 dark:text-white/90">
          Invoice {{ order?.kode_pesanan ?? '' }}
        </DialogTitle>
        <DialogDescription id="invoice-dialog-description" class="text-sm text-gray-500 dark:text-gray-400">
          Pratinjau invoice PNG. QR di dalam invoice mengarah ke halaman tracking pesanan.
        </DialogDescription>
      </DialogHeader>

      <div
        v-if="loading"
        class="flex flex-col items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50 py-16 text-sm text-gray-500 dark:border-gray-800 dark:bg-white/3 dark:text-gray-400"
      >
        <LoaderCircleIcon class="size-6 animate-spin" />
        Menyiapkan invoice...
      </div>

      <div
        v-else-if="error"
        role="alert"
        class="rounded-xl border border-error-200 bg-error-50 px-4 py-4 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
      >
        {{ error }}
        <button type="button" class="ms-2 font-medium underline" @click="load()">Coba lagi</button>
      </div>

      <div
        v-else-if="invoiceUrl"
        class="rounded-xl border border-gray-200 bg-gray-50 p-2 sm:p-3 dark:border-gray-800 dark:bg-white/3"
      >
        <img
          :src="invoiceUrl"
          :alt="`Invoice ${order?.kode_pesanan ?? ''}`"
          class="mx-auto block h-auto w-full max-w-[420px] rounded-lg bg-white shadow-sm"
        />
      </div>

      <p
        v-if="sendSuccess"
        role="status"
        class="rounded-lg border border-success-200 bg-success-50 px-3 py-2 text-xs text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-400"
      >
        {{ sendSuccess }}
      </p>

      <p
        v-if="sendError"
        role="alert"
        class="rounded-lg border border-error-200 bg-error-50 px-3 py-2 text-xs text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
      >
        {{ sendError }}
      </p>

      <p v-if="actionError" role="alert" class="text-xs text-error-500">{{ actionError }}</p>

      <DialogFooter class="mx-0 mb-0 gap-2 p-0 pt-2">
        <Button variant="outline" @click="close">Tutup</Button>
        <Button
          variant="outline"
          :disabled="loading || sending || !invoiceBlob"
          @click="sendWhatsApp"
        >
          <LoaderCircleIcon v-if="sending" class="size-4 animate-spin" />
          <WhatsappIcon v-else class="size-4" />
          {{ sending ? 'Mengirim...' : 'Kirim WA' }}
        </Button>
        <Button :disabled="!invoiceBlob || printing" @click="printInvoice">
          <LoaderCircleIcon v-if="printing" class="size-4 animate-spin" />
          <PrinterIcon v-else class="size-4" />
          {{ printing ? 'Menyiapkan cetak...' : 'Cetak Invoice' }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
