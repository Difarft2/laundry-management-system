interface SettingsResponse {
  success: boolean;
  data: {
    nama_app?: string | null;
    nomor_laundry?: string | null;
    alamat?: string | null;
    google_maps_url?: string | null;
    latitude?: number | string | null;
    longitude?: number | string | null;
  };
}

export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig();

  const apiBase = String(config.public.apiBase || "").replace(/\/+$/, "");
  const endpoint = `${apiBase}/v1/landing/settings`;
  const landingApiKey = String(config.landingApiKey || "");

  if (!apiBase || !landingApiKey) {
    throw createError({
      statusCode: 500,
      statusMessage: "Konfigurasi API landing belum lengkap.",
    });
  }

  try {
    const response = await $fetch<SettingsResponse>(endpoint, {
      method: "GET",
      headers: {
        Accept: "application/json",
        "X-Landing-Api-Key": landingApiKey,
      },
      timeout: 10000,
    });

    return {
      nama_app: response.data?.nama_app ?? "",
      nomor_laundry: response.data?.nomor_laundry ?? "",
      alamat: response.data?.alamat ?? "",
      google_maps_url: response.data?.google_maps_url ?? "",
      latitude: response.data?.latitude ?? null,
      longitude: response.data?.longitude ?? null,
    };
  } catch (error: unknown) {
    const failure = error as {
      response?: { status?: number };
    };

    console.error("[Settings API] Failed to fetch settings:", {
      status: failure.response?.status,
    });

    throw createError({
      statusCode: 502,
      statusMessage: "Pengaturan aplikasi tidak dapat dimuat.",
    });
  }
});
