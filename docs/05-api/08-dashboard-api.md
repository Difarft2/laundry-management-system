# Dashboard API

`GET /api/v1/dashboard`

Auth: Sanctum. Permission: `dashboard.view`.

Query: `period` (`7d` default, `30d`, atau `month`). Nilai tak dikenal kembali ke `7d` untuk chart pendapatan.

Contoh bentuk response tingkat atas:
```json
{
  "success": true,
  "data": {
    "role": "owner",
    "metrics": {},
    "charts": {},
    "recent": {},
    "laundry": {},
    "owner": {},
    "delivery": {}
  }
}
```

## Sections
- `role`: role utama yang dikenali dashboard.
- `metrics`: ringkasan operasional dan, untuk role tertentu, nilai finansial.
- `charts.revenue`: kategori tanggal, jumlah pesanan, pendapatan.
- `charts.payment_methods`: ringkasan metode pembayaran.
- `charts.expenses`: ringkasan pengeluaran bulan berjalan.
- `recent.orders`: pesanan terbaru.
- `recent.delivery_tasks`: tugas antar-jemput terbaru.
- `recent.activities`: aktivitas terbaru.
- `laundry.queue`: antrean laundry.
- `owner`: blok eksekutif; sebagian metrik khusus Owner.
- `delivery`: tugas aktif, riwayat, permintaan penjemputan, permintaan landing.

## Role-aware data
- Kurir tidak menerima daftar pesanan dan chart finansial; tugas dibatasi pada tugasnya dan tugas belum ditugaskan yang relevan.
- Owner/Admin menerima ringkasan finansial tertentu; beberapa properti eksekutif hanya Owner.
- Karyawan menerima metrik operasional tanpa informasi finansial sensitif.
- Key yang tidak tersedia/null jangan dianggap angka nol.

Dashboard read-only. Mutasi harus memakai endpoint domain masing-masing.
