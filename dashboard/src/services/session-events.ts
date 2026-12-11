/**
 * Koordinasi perubahan sesi lintas modul tanpa membuat ketergantungan
 * melingkar antara HTTP client, router, dan Pinia store.
 */
export type SessionEvent = 'expired' | 'signed-out' | 'switched' | 'access-denied'

type Listener = (event: SessionEvent) => void

const listeners = new Set<Listener>()

let redirectInProgress = false

export const onSessionEvent = (listener: Listener): (() => void) => {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export const emitSessionEvent = (event: SessionEvent): void => {
  for (const listener of listeners) listener(event)
}

/** Mencegah beberapa response 401 bersamaan memicu redirect berulang. */
export const beginSessionRedirect = (): boolean => {
  if (redirectInProgress) return false
  redirectInProgress = true
  return true
}

export const endSessionRedirect = (): void => {
  redirectInProgress = false
}
