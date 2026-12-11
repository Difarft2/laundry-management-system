<script setup lang="ts">
import { onBeforeUnmount, watch } from 'vue'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { CameraIcon } from '@/icons/layout'
import { useOrderQrScanner } from '@/composables/useOrderQrScanner'

const props = defineProps<{ open: boolean }>()

const emit = defineEmits<{
  (e: 'update:open', open: boolean): void
  (e: 'scanned', code: string): void
}>()

const SCANNER_ID = 'refund-order-qr-reader'

const { isScanning, scannerError, start, stop } = useOrderQrScanner(SCANNER_ID, (code) => {
  emit('scanned', code)
  emit('update:open', false)
})

const close = (): void => {
  void stop()
  emit('update:open', false)
}

watch(
  () => props.open,
  async (open) => {
    if (open) {
      await start()
      return
    }
    await stop()
  },
)

onBeforeUnmount(() => {
  void stop()
})
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent class="max-w-[calc(100%-2rem)] sm:max-w-lg">
      <DialogHeader class="gap-2 pe-10 text-start">
        <DialogTitle class="text-xl font-semibold text-gray-800 dark:text-white/90">
          Scan QR Nota
        </DialogTitle>
        <DialogDescription class="text-sm text-gray-500 dark:text-gray-400">
          Arahkan kamera ke QR pada nota pelanggan. Nomor nota akan terisi otomatis.
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-4">
        <div
          id="refund-order-qr-reader"
          class="overflow-hidden rounded-xl border border-gray-200 bg-black/5 dark:border-gray-800"
        />

        <div v-if="isScanning" class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
          <CameraIcon class="size-4 animate-pulse" />
          Kamera aktif, menunggu QR nota...
        </div>

        <div
          v-if="scannerError"
          role="alert"
          class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
          {{ scannerError }}
        </div>

        <div class="flex justify-end">
          <Button variant="outline" @click="close">Tutup Kamera</Button>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>
