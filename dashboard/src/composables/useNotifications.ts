import { computed } from 'vue'
import { useDashboardStore } from '@/stores/dashboard'
import {
  notificationsFromActivities,
  notificationRoute,
  notificationTypeLabel,
} from '@/components/layout/header/notification-dropdown/data'
import type { NotificationItem } from '@/components/layout/header/notification-dropdown/types'

/**
 * Notifikasi memakai sumber aktivitas dashboard yang sudah diterapkan backend
 * dan sudah ter-scope per role. Status baca disimpan per akun agar badge, dropdown,
 * dan halaman notifikasi konsisten tanpa membuat endpoint notifikasi baru.
 */
export const useNotifications = () => {
  const dashboard = useDashboardStore()

  const activities = computed(() =>
    dashboard.data?.data?.recent?.activities ?? [],
  )

  const notifications = computed<NotificationItem[]>(() =>
    notificationsFromActivities(activities.value, dashboard.readNotificationIds),
  )

  const unreadNotifications = computed<NotificationItem[]>(() =>
    notifications.value.filter((notification) => notification.status === 'unread'),
  )

  const unreadCount = computed<number>(() => unreadNotifications.value.length)

  const markNotificationRead = (id: string): void => {
    dashboard.markNotificationRead(id)
  }

  const markAllNotificationsRead = (): void => {
    dashboard.markNotificationsRead(unreadNotifications.value.map((notification) => notification.id))
  }

  return {
    activities,
    notifications,
    unreadNotifications,
    unreadCount,
    markNotificationRead,
    markAllNotificationsRead,
    notificationRoute,
    notificationTypeLabel,
  }
}
