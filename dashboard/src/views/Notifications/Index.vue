<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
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
import { InboxIcon, LoaderCircleIcon } from '@/icons/layout'
import { useAutoRefresh } from '@/composables/useAutoRefresh'
import { useNotifications } from '@/composables/useNotifications'
import { notificationRoute, notificationTypeLabel } from '@/components/layout/header/notification-dropdown/data'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import type { NotificationStatus, NotificationType } from '@/components/layout/header/notification-dropdown/types'

const router = useRouter()
const auth = useAuthStore()
const dashboard = useDashboardStore()
const { notifications, unreadCount, markNotificationRead, markAllNotificationsRead } = useNotifications()

useAutoRefresh({
  intervalMs: 30_000,
  enabled: () => auth.isAuthenticated,
  refresh: async () => {
    await dashboard.refresh()
  },
})

const statusFilter = ref<'all' | NotificationStatus>('all')
const typeFilter = ref<NotificationType | 'all'>('all')
const page = ref(1)
const perPage = 5

const loading = computed(() => dashboard.loading)
const error = computed(() => dashboard.error)

const filteredNotifications = computed(() => {
  return notifications.value.filter((notification) => {
    const statusMatches = statusFilter.value === 'all' || notification.status === statusFilter.value
    const typeMatches = typeFilter.value === 'all' || notification.type === typeFilter.value

    return statusMatches && typeMatches
  })
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredNotifications.value.length / perPage)))
const paginatedNotifications = computed(() => {
  const start = (page.value - 1) * perPage
  return filteredNotifications.value.slice(start, start + perPage)
})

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

const markReadAndOpen = (notification: (typeof notifications.value)[number]): void => {
  markNotificationRead(notification.id)
  void router.push(notificationRoute(notification.type))
}

const resetFilters = (): void => {
  statusFilter.value = 'all'
  typeFilter.value = 'all'
  page.value = 1
}

const goToPage = (next: number): void => {
  const maxPage = Math.max(1, Math.ceil(filteredNotifications.value.length / perPage))
  if (next < 1 || next > maxPage) return
  page.value = next
}

const goToPrevious = (): void => {
  goToPage(page.value - 1)
}

const goToNext = (): void => {
  goToPage(page.value + 1)
}

const reloadNotifications = async (): Promise<void> => {
  await dashboard.refresh()
}

watch([statusFilter, typeFilter], () => {
  page.value = 1
})

onBeforeUnmount(() => {
  // useAutoRefresh berhenti listener saat komponen unmount.
})

const hasFilters = computed(
  () => statusFilter.value !== 'all' || typeFilter.value !== 'all',
)
</script>

<template>
  <AdminLayout>
    <div class="space-y-4">
      <PageBreadcrumb page-title="Notifikasi" />

      <div
        class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-white/3"
      >
        <div>
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
            Aktivitas terbaru
          </h3>
          <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Notifikasi diperbarui dari aktivitas dashboard yang sudah diterapkan backend.
          </p>
        </div>
        <Button
          variant="outline"
          size="sm"
          :disabled="unreadCount === 0"
          @click="markAllNotificationsRead"
        >
          Tandai semua dibaca
        </Button>
      </div>

      <div
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3"
      >
        <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between lg:px-6">
          <div class="flex flex-col gap-2 sm:flex-row">
            <Select v-model="statusFilter">
              <SelectTrigger class="w-full sm:w-44" aria-label="Filter status notifikasi">
                <SelectValue placeholder="Semua status" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua status</SelectItem>
                <SelectItem value="unread">Belum dibaca</SelectItem>
                <SelectItem value="read">Sudah dibaca</SelectItem>
              </SelectContent>
            </Select>

            <Select v-model="typeFilter">
              <SelectTrigger class="w-full sm:w-44" aria-label="Filter jenis notifikasi">
                <SelectValue placeholder="Semua jenis" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua jenis</SelectItem>
                <SelectItem v-for="option in ['order', 'process', 'payment', 'delivery']" :key="option" :value="option">
                  {{ notificationTypeLabel(option as NotificationType) }}
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          <Badge variant="light" color="gray" size="sm" class="shrink-0">
            {{ unreadCount }} belum dibaca
          </Badge>
        </div>

        <div
          v-if="loading"
          class="flex items-center justify-center px-6 py-16"
        >
          <span class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <LoaderCircleIcon class="size-5 animate-spin" />
            Memuat notifikasi...
          </span>
        </div>

        <div
          v-else-if="error"
          role="alert"
          class="mx-6 my-6 rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
          {{ error }}
          <Button variant="ghost" size="sm" class="ml-2" @click="reloadNotifications">Muat ulang</Button>
        </div>

        <div
          v-else-if="paginatedNotifications.length === 0"
          class="flex flex-col items-center px-6 py-16 text-center"
        >
          <span class="mb-3 flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500">
            <InboxIcon class="size-6" />
          </span>
          <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ hasFilters ? 'Tidak ada notifikasi yang cocok.' : 'Belum ada notifikasi.' }}
          </p>
          <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            {{ hasFilters ? 'Ubah filter untuk melihat notifikasi lain.' : 'Aktivitas baru akan muncul di sini.' }}
          </p>
        </div>

        <div v-else class="px-0">
          <ul class="divide-y divide-gray-100 dark:divide-gray-800">
            <li
              v-for="item in paginatedNotifications"
              :key="item.id"
              class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ item.action }}
                  </p>
                  <Badge
                    :color="item.status === 'unread' ? 'warning' : 'gray'"
                    size="sm"
                  >
                    {{ item.status === 'unread' ? 'Belum dibaca' : 'Sudah dibaca' }}
                  </Badge>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                  {{ item.project }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                  {{ item.name }} · {{ notificationTypeLabel(item.type) }} · {{ item.time }}
                </p>
              </div>

              <Button
                variant="outline"
                size="sm"
                @click="markReadAndOpen(item)"
              >
                Buka
              </Button>
            </li>
          </ul>

          <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500 dark:text-gray-400">
              {{ filteredNotifications.length }} notifikasi
            </p>
            <Pagination v-if="totalPages > 1" class="mx-0 w-auto justify-end">
              <PaginationContent>
                <PaginationItem>
                  <PaginationPrevious
                    text="Sebelumnya"
                    size="sm"
                    :disabled="page <= 1"
                    @click="goToPrevious"
                  />
                </PaginationItem>
                <PaginationItem v-for="item in paginationPages" :key="String(item)">
                  <PaginationEllipsis v-if="typeof item === 'string'" class="size-9" />
                  <PaginationLink
                    v-else
                    href="#"
                    size="sm"
                    :is-active="item === page"
                    :disabled="page <= 1"
                    @click.prevent="goToPage(Number(item))"
                  >
                    {{ item }}
                  </PaginationLink>
                </PaginationItem>
                <PaginationItem>
                  <PaginationNext
                    text="Berikutnya"
                    size="sm"
                    :disabled="page >= totalPages"
                    @click="goToNext"
                  />
                </PaginationItem>
              </PaginationContent>
            </Pagination>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
