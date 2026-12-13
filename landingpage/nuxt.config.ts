// https://nuxt.com/docs/api/configuration/nuxt-config
const SITE_URL = "https://pemudalaundry.difarft.com";

export default defineNuxtConfig({
  compatibilityDate: "2026-11-12",

  devtools: { enabled: true },

  css: ["~/assets/css/main.css"],

  runtimeConfig: {
    // Private: hanya bisa dibaca server Nitro, tidak pernah dikirim ke browser.
    landingApiKey: "",
    public: {
      appName: "Laundry Management System",
      appUrl: SITE_URL,
      apiBase: "",
    },
  },
});
