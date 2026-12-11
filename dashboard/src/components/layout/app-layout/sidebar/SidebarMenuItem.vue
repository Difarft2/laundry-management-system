<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible'
import { SidebarMenuItem as UiSidebarMenuItem } from '@/components/ui/sidebar'
import { ChevronDownIcon } from '@/icons/layout'
import { cn } from '@/utils/cn'
import SidebarSubmenuList from './SidebarSubmenuList.vue'
import type { NavItem } from './types'

interface SidebarMenuItemProps {
  nav: NavItem
  isOpen: boolean
  showContent: boolean
  pathname: string
}

const props = defineProps<SidebarMenuItemProps>()

const emit = defineEmits<{ (e: 'toggle'): void }>()

const isSubItemActive = (path: string) => path === props.pathname

const allSubItems = computed(
  () => props.nav.subItemGroups?.flatMap((group) => group.items) ?? props.nav.subItems ?? [],
)
const hasSubItems = computed(() => allSubItems.value.length > 0)
const hasActiveChild = computed(() =>
  allSubItems.value.some((subItem) => isSubItemActive(subItem.path)),
)
const isDirectActive = computed(() => {
  if (!props.nav.path) return false
  if (props.nav.splitNavigation) {
    return props.pathname === props.nav.path || props.pathname.startsWith(`${props.nav.path}/`)
  }
  return props.nav.path === props.pathname
})
const isItemActive = computed(() => {
  if (!hasSubItems.value) return isDirectActive.value
  return props.nav.splitNavigation ? isDirectActive.value : props.isOpen || hasActiveChild.value
})
const isPanelOpen = computed(() => props.showContent && props.isOpen)
</script>

<template>
  <UiSidebarMenuItem>
    <Collapsible v-if="hasSubItems && nav.splitNavigation" :open="isPanelOpen">
      <div class="flex items-center gap-1">
        <RouterLink
          v-if="nav.path && !nav.disabled"
          :to="nav.path"
          :target="nav.target"
          :class="
            cn(
              'group menu-item min-w-0 flex-1',
              isItemActive ? 'menu-item-active' : 'menu-item-inactive',
              !showContent ? 'lg:justify-center' : 'lg:justify-start',
            )
          "
        >
          <span :class="cn(isItemActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive')">
            <component :is="nav.icon" class="size-6 stroke-[1.5px]" />
          </span>
          <span v-if="showContent" class="menu-item-text">{{ nav.name }}</span>
        </RouterLink>
        <button
          v-if="showContent"
          type="button"
          :aria-expanded="isOpen"
          :aria-label="isOpen ? `Tutup submenu ${nav.name}` : `Buka submenu ${nav.name}`"
          class="group flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300"
          @click="emit('toggle')"
        >
          <ChevronDownIcon
            :class="
              cn(
                'h-5 w-5 transition-transform duration-200',
                isOpen ? 'rotate-180 text-brand-500' : '',
              )
            "
          />
        </button>
      </div>
      <CollapsibleContent>
        <SidebarSubmenuList
          :items="nav.subItems"
          :groups="nav.subItemGroups"
          :pathname="pathname"
        />
      </CollapsibleContent>
    </Collapsible>
    <Collapsible v-else-if="hasSubItems" :open="isPanelOpen" @update:open="emit('toggle')">
      <CollapsibleTrigger
        :class="
          cn(
            'group menu-item cursor-pointer',
            isItemActive ? 'menu-item-active' : 'menu-item-inactive',
            !showContent ? 'lg:justify-center' : 'lg:justify-start',
          )
        "
      >
        <span :class="cn(isItemActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive')">
          <component :is="nav.icon" class="size-6 stroke-[1.5px]" />
        </span>
        <span v-if="showContent" class="menu-item-text">{{ nav.name }}</span>
        <span
          v-if="nav.new && showContent"
          :class="
            cn(
              'menu-dropdown-badge absolute inset-e-10 ms-auto',
              isItemActive ? 'menu-dropdown-badge-active' : 'menu-dropdown-badge-inactive',
            )
          "
        >
          new
        </span>
        <ChevronDownIcon
          v-if="showContent"
          :class="
            cn(
              'ms-auto h-5 w-5 transition-transform duration-200',
              isOpen ? 'rotate-180 text-brand-500' : '',
            )
          "
        />
      </CollapsibleTrigger>
      <CollapsibleContent>
        <SidebarSubmenuList
          :items="nav.subItems"
          :groups="nav.subItemGroups"
          :pathname="pathname"
        />
      </CollapsibleContent>
    </Collapsible>
    <RouterLink
      v-else-if="nav.path && !nav.disabled"
      :to="nav.path"
      :target="nav.target"
      :class="cn('group menu-item', isItemActive ? 'menu-item-active' : 'menu-item-inactive')"
    >
      <span :class="cn(isItemActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive')">
        <component :is="nav.icon" class="size-6 stroke-[1.5px]" />
      </span>
      <span v-if="showContent" class="menu-item-text">{{ nav.name }}</span>
    </RouterLink>
    <div
      v-else-if="nav.disabled"
      :class="
        cn(
          'menu-item cursor-not-allowed text-gray-400 dark:text-gray-500',
          !showContent ? 'lg:justify-center' : 'lg:justify-start',
        )
      "
      :title="`${nav.name} belum tersedia`"
    >
      <span class="text-gray-400 dark:text-gray-500">
        <component :is="nav.icon" class="size-6 stroke-[1.5px]" />
      </span>
      <span v-if="showContent" class="menu-item-text">{{ nav.name }}</span>
      <span
        v-if="showContent"
        class="ms-auto rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-gray-400 uppercase dark:bg-white/5 dark:text-gray-500"
      >
        Segera
      </span>
    </div>
  </UiSidebarMenuItem>
</template>
