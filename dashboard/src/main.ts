import 'flatpickr/dist/flatpickr.css'
import 'jsvectormap/dist/jsvectormap.css'
// App styles last so they override vendor CSS
import './assets/main.css'

import { createApp } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import App from './App.vue'
import router from './router'
import { pinia } from './stores'
import { initRTL } from './composables/useRTL'
import { startSessionController } from './services/session-controller'

initRTL()

import PwaOverlay from './components/PwaOverlay.vue'
// ...
const app = createApp(App)

app.component('PwaOverlay', PwaOverlay)

app.use(pinia)
app.use(router)
app.use(VueApexCharts)

startSessionController(pinia, router)

app.mount('#app')
