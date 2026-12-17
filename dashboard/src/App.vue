<template>
  <ConfigProvider :dir="dir">
    <ThemeProvider>
      <SidebarProvider>
        <RouterView />
        <!-- PWA disabled temporarily: PwaOverlay removed -->
      </SidebarProvider>
    </ThemeProvider>
  </ConfigProvider>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ConfigProvider } from 'reka-ui'
import ThemeProvider from './components/layout/ThemeProvider.vue'
import SidebarProvider from './components/layout/SidebarProvider.vue'
import { useRTL } from './composables/useRTL'
import { useSettingsStore } from './stores/settings'

const { isRtl } = useRTL()
const dir = computed(() => (isRtl.value ? 'rtl' : 'ltr'))

const settings = useSettingsStore()
const route = useRoute()

watch(
  () => [route.meta.title, settings.namaApp] as const,
  ([pageTitle, namaApp]) => {
    const appName = namaApp || 'Laundry Management System'

    document.title = pageTitle ? `${String(pageTitle)} | ${appName}` : appName
  },
  { immediate: true },
)

// Pemuatan settings ditangani oleh router guard.
</script>
