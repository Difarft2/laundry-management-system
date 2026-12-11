<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { ScrollArea } from '@/components/ui/scroll-area'
import { BellIcon, XIcon } from '@/icons/layout'
import { buttonVariants } from '@/components/ui/button'
import { cn } from '@/utils/cn'
import { getInitials } from '@/utils/get-initials'
import { useDashboardStore } from '@/stores/dashboard'
import { useNotifications } from '@/composables/useNotifications'
import { notificationRoute, notificationTypeLabel } from '@/components/layout/header/notification-dropdown/data'
import type { NotificationItem } from './types'

const dashboard = useDashboardStore()
const { notifications, unreadCount, markNotificationRead, markAllNotificationsRead } = useNotifications()

const isOpen = ref(false)

const loading = computed(() => dashboard.loading)
const error = computed(() => dashboard.error)
const hasNotifications = computed(() => notifications.value.length > 0)
const notifying = computed(() => unreadCount.value > 0)

const handleNotificationSelect = (item: NotificationItem, event: Event): void => {
  event.preventDefault()
  markNotificationRead(item.id)
  isOpen.value = false
}

const handleMarkAllRead = (): void => {
  markAllNotificationsRead()
}

const handleClose = (open: boolean): void => {
  isOpen.value = open
}
</script>

<template>
  <DropdownMenu :open="isOpen" @update:open="handleClose">
    <DropdownMenuTrigger
      :class="buttonVariants({ variant: 'outline', size: 'icon-lg', class: 'relative' })"
      aria-label="Toggle notifications"
    >
      <span
        v-if="unreadCount > 0"
        class="absolute end-0 -top-0.5 z-10 h-2 w-2 translate-x-1/2 rounded-full bg-orange-400"
      >
        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75" />
      </span>
      <BellIcon class="size-auto!" />
      <Badge
        v-if="unreadCount > 0"
        variant="light"
        color="warning"
        size="sm"
        class="absolute -top-1.5 -end-1.5 h-4.5 min-w-4.5 rounded-full px-1 text-[10px] font-semibold"
      >
        {{ unreadCount }}
      </Badge>
    </DropdownMenuTrigger>

    <DropdownMenuContent
      align="end"
      :side-offset="12"
      class="w-87.5 overflow-hidden p-3 sm:w-90.25 dark:bg-[#1E2635]"
    >
      <div class="flex items-center justify-between pb-3">
        <h5 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Notifikasi</h5>
        <div class="flex items-center gap-1">
          <Button
            variant="ghost"
            size="sm"
            class="h-7 text-xs text-gray-500 dark:text-gray-400"
            :disabled="unreadCount === 0"
            @click="handleMarkAllRead"
          >
            Tandai semua dibaca
          </Button>
          <Button
            variant="ghost"
            size="icon-xs"
            aria-label="Close notifications"
            @click="isOpen = false"
          >
            <XIcon class="size-5" />
          </Button>
        </div>
      </div>

      <DropdownMenuSeparator class="my-0" />

      <ScrollArea class="h-96">
        <div class="flex flex-col pe-2">
          <p v-if="loading" class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
            Memuat notifikasi...
          </p>
          <p v-else-if="error" class="py-10 text-center text-sm text-error-700 dark:text-error-400">
            Tidak dapat memuat notifikasi.
          </p>
          <template v-else-if="hasNotifications">
            <DropdownMenuItem
              v-for="item in notifications"
              :key="item.id"
              @select="handleNotificationSelect(item, $event)"
              class="flex items-start gap-3 rounded-lg p-3 hover:bg-gray-100 dark:hover:bg-white/5"
            >
              <Avatar size="default">
                <AvatarFallback>{{ getInitials(item.name) }}</AvatarFallback>
              </Avatar>
              <span class="block flex-1 text-start">
                <span class="mb-1.5 block space-x-1 text-sm text-gray-500 dark:text-gray-400">
                  <span class="font-medium text-gray-800 dark:text-white/90">
                    {{ item.name }}
                  </span>
                  <span>{{ item.action }}</span>
                  <span class="font-medium text-gray-800 dark:text-white/90">
                    {{ item.project }}
                  </span>
                </span>
                <span class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                  <span>{{ notificationTypeLabel(item.type) }}</span>
                  <span>·</span>
                  <span>{{ item.time }}</span>
                  <Badge
                    :color="item.status === 'unread' ? 'warning' : 'gray'"
                    size="sm"
                    class="h-5 rounded-lg px-1.5 text-[10px]"
                  >
                    {{ item.status === 'unread' ? 'Belum dibaca' : 'Sudah dibaca' }}
                  </Badge>
                </span>
              </span>
            </DropdownMenuItem>
            <DropdownMenuSeparator
              class="my-0.5 bg-gray-100 last-of-type:hidden dark:bg-gray-700"
            />
          </template>
          <p
            v-else
            class="py-10 text-center text-sm text-gray-500 dark:text-gray-400"
          >
            Belum ada aktivitas terbaru.
          </p>
        </div>
      </ScrollArea>

      <RouterLink
        to="/notifications"
        :class="buttonVariants({ variant: 'outline', size: 'default', class: 'mt-3 w-full' })"
        @click="isOpen = false"
      >
        Lihat semua notifikasi
      </RouterLink>
    </DropdownMenuContent>
  </DropdownMenu>
</template>
