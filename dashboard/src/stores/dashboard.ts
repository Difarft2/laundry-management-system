import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { fetchDashboard, type DashboardApi, type DashboardPeriod } from '@/services/dashboard'
import { onOperationalChange } from '@/services/data-events'
import { onSessionEvent } from '@/services/session-events'
import { normalizeApiError } from '@/services/http'

interface DashboardCacheEntry {
  data: DashboardApi | null
  period: DashboardPeriod
  error: string | null
  fetchedAt: number | null
  loading: boolean
}

/** Data dashboard dianggap segar selama 15 detik. */
const STALE_AFTER_MS = 15_000

const createEntry = (): DashboardCacheEntry => ({
  data: null,
  period: '7d',
  error: null,
  fetchedAt: null,
  loading: false,
})

export const useDashboardStore = defineStore('dashboard', () => {
  const accountKey = ref<string | null>(null)
  const entries = ref<Record<string, DashboardCacheEntry>>({})
  const readNotificationIds = ref<string[]>([])

  const notificationStorageKey = computed(() =>
    accountKey.value ? `pemuda_laundry.notifications.read.${accountKey.value}` : null,
  )

  const loadReadNotificationIds = (): void => {
    const key = notificationStorageKey.value
    if (!key) {
      readNotificationIds.value = []
      return
    }

    try {
      const raw = localStorage.getItem(key)
      const parsed: unknown = raw ? JSON.parse(raw) : []
      readNotificationIds.value = Array.isArray(parsed) ? parsed.map(String) : []
    } catch {
      readNotificationIds.value = []
    }
  }

  const persistReadNotificationIds = (): void => {
    const key = notificationStorageKey.value
    if (!key) {
      readNotificationIds.value = []
      return
    }

    try {
      localStorage.setItem(key, JSON.stringify(readNotificationIds.value))
    } catch {
      // Penyimpanan lokal tidak wajib untuk status baca; state tetap berjalan
      // selama tab terbuka.
    }
  }

  watch(accountKey, loadReadNotificationIds)
  watch(readNotificationIds, persistReadNotificationIds)

  const current = computed(() =>
    accountKey.value ? entries.value[accountKey.value] : undefined,
  )
  const data = computed(() => current.value?.data ?? null)
  const loading = computed(() => current.value?.loading ?? false)
  const error = computed(() => current.value?.error ?? null)
  const period = computed<DashboardPeriod>({
    get: () => current.value?.period ?? '7d',
    set: (value) => {
      if (current.value) current.value.period = value
    },
  })
  const loaded = computed(() => data.value !== null)
  const lastFetchedAt = computed(() => current.value?.fetchedAt ?? null)

  const ensureEntry = (): DashboardCacheEntry | null => {
    if (!accountKey.value) return null
    if (!entries.value[accountKey.value]) {
      entries.value[accountKey.value] = createEntry()
    }
    return entries.value[accountKey.value]
  }

  /**
   * Cache dipisah per akun. Setiap pergantian sesi membuang seluruh entri,
   * sehingga data Owner tidak mungkin dipakai ulang oleh akun lain.
   */
  const beginAccount = (key: string | null): void => {
    entries.value = {}
    accountKey.value = key
  }

  const reset = (): void => beginAccount(null)

  /** Tandai data kedaluwarsa tanpa menghilangkan tampilan saat refresh berjalan. */
  const invalidate = (clearData = false): void => {
    for (const entry of Object.values(entries.value)) {
      entry.fetchedAt = null
      if (clearData) {
        entry.data = null
        entry.error = null
      }
    }
  }

  const load = async (nextPeriod: DashboardPeriod = period.value, force = false): Promise<void> => {
    const entry = ensureEntry()
    if (!entry || entry.loading) return

    const isFresh =
      entry.data !== null &&
      entry.fetchedAt !== null &&
      Date.now() - entry.fetchedAt < STALE_AFTER_MS

    if (!force && isFresh) return

    entry.period = nextPeriod
    entry.loading = true
    entry.error = null

    try {
      entry.data = await fetchDashboard(nextPeriod)
      entry.fetchedAt = Date.now()
    } catch (requestError) {
      entry.error = normalizeApiError(requestError).message
      entry.data = null
      entry.fetchedAt = null
    } finally {
      entry.loading = false
    }
  }

  const markNotificationsRead = (ids: string[]): void => {
    const currentIds = readNotificationIds.value
    const nextIds = [...currentIds]

    for (const id of ids) {
      if (id && !nextIds.includes(id)) nextIds.push(id)
    }

    readNotificationIds.value = nextIds
  }

  const markNotificationRead = (id: string): void => {
    markNotificationsRead([id])
  }

  const refresh = async (): Promise<void> => {
    await load(period.value, true)
  }

  // Semua mutasi operasional membuat cache dashboard kedaluwarsa. Halaman yang
  // sedang terbuka langsung di-refresh oleh useAutoRefresh; halaman lain akan
  // memuat ulang saat dibuka.
  onOperationalChange(() => invalidate())

  onSessionEvent((event) => {
    if (event === 'access-denied') {
      invalidate(true)
      return
    }
    reset()
  })

  return {
    accountKey,
    data,
    period,
    loading,
    error,
    loaded,
    lastFetchedAt,
    readNotificationIds,
    markNotificationsRead,
    markNotificationRead,
    beginAccount,
    reset,
    invalidate,
    load,
    refresh,
  }
})
