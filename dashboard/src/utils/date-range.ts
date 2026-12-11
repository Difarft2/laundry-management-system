/** Rentang tanggal operasional. Format YYYY-MM-DD, waktu lokal (bukan UTC). */

export const RANGE_OPTIONS = [7, 15, 20, 30] as const

const pad = (value: number): string => String(value).padStart(2, '0')

export const toDateString = (date: Date): string =>
  `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`

/** Rentang [hari ini - (days-1), hari ini]; days=7 → 7 hari termasuk hari ini. */
export const dateRange = (
  days: number,
  today: Date = new Date(),
): { from: string; to: string } => {
  const end = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  const start = new Date(end)
  start.setDate(end.getDate() - (days - 1))
  return { from: toDateString(start), to: toDateString(end) }
}
