import type { DashboardActivityApi } from '@/services/dashboard'

export type NotificationStatus = 'unread' | 'read'

export type NotificationType = DashboardActivityApi['type']

export interface NotificationItem {
  id: string
  type: NotificationType
  name: string
  action: string
  project: string
  time: string
  status: NotificationStatus
  user?: string | null
  role?: string | null
}
