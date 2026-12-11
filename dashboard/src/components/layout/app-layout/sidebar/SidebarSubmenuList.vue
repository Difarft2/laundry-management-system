<script setup lang="ts">
import SidebarSubmenuItem from './SidebarSubmenuItem.vue'
import type { SubItem, SubItemGroup } from './types'

interface SidebarSubmenuListProps {
  items?: SubItem[]
  groups?: SubItemGroup[]
  pathname: string
}

const props = defineProps<SidebarSubmenuListProps>()

const isActive = (path: string) => path === props.pathname
</script>

<template>
  <div v-if="groups?.length" class="ms-9 mt-2 space-y-3">
    <div v-for="group in groups" :key="group.label">
      <p
        class="mb-1 px-3 text-[10px] font-semibold tracking-wide text-gray-400 uppercase dark:text-gray-500"
      >
        {{ group.label }}
      </p>
      <ul class="space-y-1">
        <SidebarSubmenuItem
          v-for="subItem in group.items"
          :key="subItem.name"
          :sub-item="subItem"
          :is-active="isActive(subItem.path)"
        />
      </ul>
    </div>
  </div>
  <ul v-else class="ms-9 mt-2 space-y-1">
    <SidebarSubmenuItem
      v-for="subItem in items"
      :key="subItem.name"
      :sub-item="subItem"
      :is-active="isActive(subItem.path)"
    />
  </ul>
</template>
