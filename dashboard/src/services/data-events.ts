/**
 * Event perubahan data operasional. Dipancarkan dari lapisan service setelah
 * mutasi berhasil sehingga refresh dashboard tidak bergantung pada komponen
 * tertentu dan tidak perlu menunggu interval polling.
 */
export type OperationalScope =
  | 'orders'
  | 'payments'
  | 'delivery'
  | 'expenses'
  | 'refunds'
  | 'customers'
  | 'regions'
  | 'master'

type Listener = (scope: OperationalScope) => void

const listeners = new Set<Listener>()

export const onOperationalChange = (listener: Listener): (() => void) => {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export const emitOperationalChange = (scope: OperationalScope): void => {
  for (const listener of listeners) listener(scope)
}
