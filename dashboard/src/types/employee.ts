export interface EmployeeDashboardMetrics {
  date: string
  orders_in_today: number
  orders_done_today: number
  active_order_burden: number
  payment_attention: number
  cash_in_today: number
}

export interface RecapOrderItem {
  kode_pesanan: string
  nama_pelanggan: string
  no_hp: string
  status_pesanan: string
  status_pembayaran: 'belum_bayar' | 'belum_lunas' | 'lunas'
  total_tagihan: number
  jumlah_dibayar: number
  sisa_tagihan: number
  tanggal_masuk: string
}

export interface RecapPaymentItem {
  kode_pembayaran: string
  kode_pesanan: string | null
  nama_pelanggan: string | null
  nama_metode: string | null
  jenis_pembayaran: string
  jumlah: number
  tanggal_pembayaran: string
}

export interface RecapMethodBreakdown {
  id_metode_pembayaran: number
  nama_metode: string
  jumlah_transaksi: number
  total: number
}

export interface RecapSummary {
  orders_in: number
  cash_in: number
  orders_done: number
  orders_waiting: number
  unpaid_orders: number
}

export interface RecapOrderList {
  count: number
  items: RecapOrderItem[]
}

export interface DailyRecapData {
  date: string
  summary?: RecapSummary
  orders: {
    count: number
    items: RecapOrderItem[]
    status_counts: {
      belum_bayar: number
      belum_lunas: number
      lunas: number
    }
    total_tagihan: number
    total_dibayar: number
    total_sisa: number
  }
  payments: {
    count: number
    items: RecapPaymentItem[]
    total_penerimaan: number
    methods: RecapMethodBreakdown[]
  }
  done_orders?: RecapOrderList
  waiting_orders?: RecapOrderList
  unpaid_orders?: RecapOrderList
}
