import { nextTick, onBeforeUnmount, ref } from 'vue'
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode'
import { extractOrderCode } from '@/utils/order-qr'

/**
 * Scanner QR nota bersama. QR nota berisi Nomor Nota mentah (ORD-...), bukan
 * ID internal. Setelah kode valid terbaca, scanner berhenti agar tidak
 * memicu lookup berulang.
 *
 * @param elementId id elemen HTML tempat canvas/diagnostik html5-qrcode ditempel.
 *        Elemen wajib sudah ada di DOM saat `start()` dipanggil (jangan di-toggle
 *        oleh v-show sebelum start).
 */
export const useOrderQrScanner = (elementId: string, onCode: (code: string) => void) => {
  const isScanning = ref(false)
  const scannerError = ref('')

  let scanner: Html5Qrcode | null = null
  let hasResult = false
  let starting = false

  const stop = async (): Promise<void> => {
    if (!scanner) return

    const instance = scanner
    scanner = null
    isScanning.value = false

    try {
      // isScanning adalah properti boolean, bukan method.
      if (instance.isScanning) {
        await instance.stop()
      }
      await instance.clear()
    } catch {
      // Kamera bisa sudah ditutup browser/dialog.
    }
  }

  const start = async (): Promise<void> => {
    if (starting) return
    starting = true

    try {
      scannerError.value = ''
      hasResult = false

      await stop()
      await nextTick()

      scanner = new Html5Qrcode(elementId, {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        verbose: false,
      })

      await scanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 240, height: 240 } },
        (decodedText) => {
          if (hasResult) return

          const code = extractOrderCode(decodedText)
          if (!code) {
            scannerError.value =
              'QR Code tidak valid. Pastikan QR berasal dari nota Laundry Management Systemment Systemment Systemment Systemment System.'
            return
          }

          // Kunci dulu agar frame berikutnya tidak memicu proses berulang.
          hasResult = true
          isScanning.value = false

          // Berhenti kamera sekaligus menunggu selesai sebelum memanggil callback,
          // sehingga dialog tidak bisa diulang dan tidak ada frame ganda.
          void stop()
            .catch(() => undefined)
            .finally(() => onCode(code))
        },
        () => {
          // Frame belum terbaca.
        },
      )

      isScanning.value = true
    } catch {
      scannerError.value =
        'Kamera tidak dapat dibuka. Pastikan izin kamera diberikan dan halaman diakses melalui HTTPS.'
      await stop()
    } finally {
      starting = false
    }
  }

  onBeforeUnmount(() => {
    void stop()
  })

  return { isScanning, scannerError, start, stop }
}
