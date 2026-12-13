const ORDER_CODE_PATTERN = /[A-Z]{2,}-[A-Z0-9-]+/i

/**
 * QR pada nota Laundry Management Systemment Systemment System berisi Nomor Nota mentah (contoh:
 * ORD-20261130-K8MECWRD), bukan ID internal. Fungsi ini juga menerima teks
 * yang memuat Nomor Nota (misalnya URL) agar hasil scan tetap konsisten
 * dengan input manual. Mengembalikan string kosong bila tidak ada Nomor Nota.
 */
export const extractOrderCode = (input: string): string => {
  const value = String(input ?? '').trim()
  if (!value) return ''

  const match = value.match(ORDER_CODE_PATTERN)
  if (!match) return ''

  return match[0].replace(/[^A-Z0-9]+$/i, '').toUpperCase()
}

export const isValidOrderCode = (input: string): boolean => extractOrderCode(input).length > 0
