import { onBeforeUnmount, onMounted } from 'vue'
import { onOperationalChange, type OperationalScope } from '@/services/data-events'

interface AutoRefreshOptions {
  /** Interval polling saat tab aktif (ms). */
  intervalMs?: number
  refresh: () => Promise<void> | void
  /** Misalnya hanya jalankan ketika pengguna sedang login. */
  enabled?: () => boolean
  /** Undefined berarti semua perubahan operasional memicu refresh. */
  scopes?: OperationalScope[]
}

/**
 * Refresh berkala yang aman untuk dashboard: berhenti saat tab tidak aktif,
 * langsung jalan saat tab aktif kembali, serta dipicu segera oleh mutasi
 * operasional. Request yang masih berjalan tidak akan ditumpuk.
 */
export const useAutoRefresh = (options: AutoRefreshOptions): void => {
  const intervalMs = options.intervalMs ?? 30_000
  let timer: ReturnType<typeof setInterval> | null = null
  let disposed = false
  let inFlight = false

  const execute = async (): Promise<void> => {
    if (disposed || inFlight) return
    if (document.visibilityState !== 'visible') return
    if (options.enabled && !options.enabled()) return

    inFlight = true
    try {
      await options.refresh()
    } catch {
      // Error sudah ditangani store; polling harus tetap berjalan.
    } finally {
      inFlight = false
    }
  }

  const stop = (): void => {
    if (timer === null) return
    clearInterval(timer)
    timer = null
  }

  const start = (): void => {
    stop()
    if (disposed || document.visibilityState !== 'visible') return
    timer = setInterval(() => void execute(), intervalMs)
  }

  const onVisibilityChange = (): void => {
    if (document.visibilityState === 'visible') {
      void execute()
      start()
    } else {
      stop()
    }
  }

  const stopListening = onOperationalChange((scope) => {
    if (options.scopes && !options.scopes.includes(scope)) return
    void execute()
  })

  onMounted(() => {
    document.addEventListener('visibilitychange', onVisibilityChange)
    start()
  })

  onBeforeUnmount(() => {
    disposed = true
    stop()
    stopListening()
    document.removeEventListener('visibilitychange', onVisibilityChange)
  })
}
