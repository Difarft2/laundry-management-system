import type { DashboardActivityApi } from '@/services/dashboard'
import type { NotificationItem, NotificationStatus, NotificationType } from './types'
import { formatDateTime } from '@/utils/format'

/** Label singkat untuk kebutuhan filter halaman notifikasi. */
export const NOTIFICATION_TYPE_OPTIONS: Array<{ value: NotificationType; label: string }> = [
  { value: 'order', label: 'Pesanan' },
  { value: 'process', label: 'Proses Laundry' },
  { value: 'payment', label: 'Pembayaran' },
  { value: 'delivery', label: 'Pengiriman' },
]

export const notificationTypeLabel = (type: NotificationType): string =>
  NOTIFICATION_TYPE_OPTIONS.find((option) => option.value === type)?.label ?? type

/** Halaman tujuan untuk membuka notifikasi dari daftar aktivitas. */
export const notificationRoute = (type: NotificationType): string => {
  switch (type) {
    case 'order':
      return '/orders'
    case 'process':
      return '/laundry-process'
    case 'payment':
      return '/payments'
    case 'delivery':
      return '/pickup-delivery'
    default:
      return '/'
  }
}

/** Notifikasi berasal dari aktivitas nyata yang dikirim endpoint dashboard. */
export const notificationsFromActivities = (
  activities: DashboardActivityApi[],
  readIds: string[] = [],
): NotificationItem[] => {
  const unique = new Map<string, NotificationItem>()

  for (const activity of activities) {
    if (unique.has(activity.id)) continue

    const date = new Date(activity.time)

    unique.set(activity.id, {
      id: activity.id,
      type: activity.type,
      name: activity.user ?? 'Sistem',
      action: activity.title,
      project: activity.description,
      time: Number.isNaN(date.getTime()) ? '' : formatDateTime(activity.time),
      status: readIds.includes(activity.id) ? 'read' as NotificationStatus : 'unread' as NotificationStatus,
      user: activity.user ?? null,
      role: activity.role ?? null,
    })
  }

  return Array.from(unique.values())
}
