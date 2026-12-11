<script setup lang="ts">
import MetricCard from './MetricCard.vue'
import type { MetricItem } from './types'

interface MetricsGridProps {
  metrics: MetricItem[]
}

defineProps<MetricsGridProps>()
</script>

<template>
  <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
    <MetricCard v-for="metric in metrics" :key="metric.id" :metric="metric" />
  </div>
</template>
