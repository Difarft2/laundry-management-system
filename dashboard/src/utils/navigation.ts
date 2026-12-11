/**
 * Menentukan apakah sebuah path navigasi sedang aktif.
 *
 * Path detail (mis. /orders/12) tetap menandai menu induknya aktif,
 * sedangkan root "/" hanya aktif tepat di halaman dashboard.
 */
export const isActivePath = (pathname: string, path: string): boolean => {
  if (path === '/') {
    return pathname === '/'
  }

  return pathname === path || pathname.startsWith(`${path}/`)
}
