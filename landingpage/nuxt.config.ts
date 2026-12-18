// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: "2026-11-12",

  devtools: { enabled: false },

  css: ["~/assets/css/main.css"],

  runtimeConfig: {
    // Otomatis diisi oleh NUXT_LANDING_API_KEY dari .env
    landingApiKey: "",
    public: {
      appName: "Laundry Management System",
      // Otomatis diisi oleh NUXT_PUBLIC_APP_URL dari .env
      appUrl: "",
      // Otomatis diisi oleh NUXT_PUBLIC_API_BASE dari .env
      apiBase: "",
    },
  },
});
