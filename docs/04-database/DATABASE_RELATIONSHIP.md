# DATABASE_RELATIONSHIP

## 1. Tujuan dan ruang lingkup

Dokumen ini menjelaskan hubungan antar tabel pada skema database Laundry Management Systemment Systemment Systemment Systemment Systemment System, termasuk foreign key eksplisit, aturan penghapusan yang didefinisikan pada constraint, tabel pivot otorisasi, serta hubungan logis yang tidak ditegakkan oleh foreign key.

## 2. Dasar pembacaan

Dump berisi **67 tabel** dan **71 constraint foreign key eksplisit**. Seluruh tabel yang diperiksa menggunakan InnoDB. Relasi yang ditulis sebagai foreign key di bawah hanya berasal dari klausa `CONSTRAINT ... FOREIGN KEY ... REFERENCES` di dalam dump.

Hal penting:
- Kolom dengan nama seperti `*_id` tidak otomatis merupakan foreign key.
- Indeks biasa atau unique index bukan foreign key.
- Relasi polymorphic menggunakan pasangan `model_type` dan `model_id` tidak dapat menunjuk satu tabel target tetap.
- Kolom `source_type` dan `source_id` merupakan pola referensi berbasis tipe/sumber; tanpa FK, integritas targetnya harus dijaga oleh aplikasi.
- Dump ini adalah snapshot struktur; tidak memuat riwayat perubahan migration.

## 3. Diagram relasi inti

Diagram berikut menampilkan sebagian relasi operasional yang paling sentral. Panah menunjukkan arah dari tabel pemilik foreign key menuju tabel yang direferensikan.

```mermaid
erDiagram
    CUSTOMERS o|--o{ PESANAN : "customer_id (opsional)"
    USERS o|--o{ PESANAN : "id_user (opsional)"
    PESANAN ||--o{ DETAIL_PESANAN : "id_pesanan"
    LAYANAN ||--o{ DETAIL_PESANAN : "id_layanan"
    WAKTU_LAYANAN ||--o{ LAYANAN : "id_waktu_layanan"
    DETAIL_PESANAN ||--o{ PROSES_LAUNDRY : "id_detail_pesanan"
    PESANAN ||--o{ PEMBAYARAN : "id_pesanan"
    METODE_PEMBAYARAN ||--o{ PEMBAYARAN : "id_metode_pembayaran"
    PEMBAYARAN o|--o{ REFUNDS : "id_pembayaran (opsional)"
    PESANAN o|--o{ ANTAR_JEMPUT : "id_pesanan (opsional)"
    USERS o|--o{ ANTAR_JEMPUT : "id_kurir (opsional)"
    ANTAR_JEMPUT ||--o{ RIWAYAT_ANTAR_JEMPUT : "id_antar_jemput"
    PESANAN ||--o{ RIWAYAT_STATUS_PESANAN : "id_pesanan"
```

Diagram bersifat ringkasan. Daftar lengkap constraint tersedia pada bagian 4.

## 4. Daftar foreign key eksplisit

### Operasional laundry & pesanan

- `detail_pesanan.id_layanan` → `layanan.id_layanan`.
- `detail_pesanan.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `discount_allocations.id_detail_pesanan` → `detail_pesanan.id_detail_pesanan` — ON DELETE CASCADE.
- `discount_allocations.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `layanan.id_waktu_layanan` → `waktu_layanan.id_waktu_layanan`.
- `pesanan.customer_id` → `customers.id_customer` — ON DELETE SET NULL.
- `pesanan.id_user` → `users.id` — ON DELETE SET NULL.
- `proses_laundry.id_detail_pesanan` → `detail_pesanan.id_detail_pesanan` — ON DELETE CASCADE.
- `proses_laundry.id_user` → `users.id` — ON DELETE SET NULL.
- `riwayat_proses_laundry.id_proses_laundry` → `proses_laundry.id_proses_laundry` — ON DELETE CASCADE.
- `riwayat_proses_laundry.id_user` → `users.id` — ON DELETE SET NULL.
- `riwayat_status_pesanan.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `riwayat_status_pesanan.id_user` → `users.id` — ON DELETE SET NULL.

### Pelanggan & wilayah

- `customer_mapping_reviews.candidate_customer_id` → `customers.id_customer` — ON DELETE SET NULL.
- `regions.parent_id` → `regions.id_region`.

### Antar-jemput

- `antar_jemput.id_kurir` → `users.id` — ON DELETE SET NULL.
- `antar_jemput.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `riwayat_antar_jemput.id_antar_jemput` → `antar_jemput.id_antar_jemput` — ON DELETE CASCADE.
- `riwayat_antar_jemput.id_user` → `users.id` — ON DELETE SET NULL.

### Pembayaran & refund

- `payment_attempt_events.id_pembayaran` → `pembayaran.id_pembayaran` — ON DELETE CASCADE.
- `payment_attempt_events.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `payment_reconciliations.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `pembayaran.id_metode_pembayaran` → `metode_pembayaran.id_metode_pembayaran`.
- `pembayaran.id_pesanan` → `pesanan.id_pesanan` — ON DELETE CASCADE.
- `pembayaran.id_user` → `users.id` — ON DELETE SET NULL.
- `pembayaran.parent_attempt_id` → `pembayaran.id_pembayaran` — ON DELETE SET NULL.
- `refund_events.id_refund` → `refunds.id_refund` — ON DELETE CASCADE.
- `refunds.id_pembayaran` → `pembayaran.id_pembayaran` — ON DELETE SET NULL.
- `refunds.id_pesanan` → `pesanan.id_pesanan`.

### Pengeluaran

- `expense_payments.cash_account_id` → `cash_accounts.id_cash_account`.
- `expense_payments.id_pengeluaran` → `pengeluaran.id_pengeluaran`.
- `expense_payments.ledger_entry_id` → `cash_ledger_entries.id_ledger_entry`.
- `expense_status_histories.id_pengeluaran` → `pengeluaran.id_pengeluaran` — ON DELETE CASCADE.
- `pengeluaran.id_user` → `users.id` — ON DELETE SET NULL.
- `pengeluaran.kategori_id` → `expense_categories.id_kategori` — ON DELETE SET NULL.

### Kas & buku besar

- `cash_account_opening_balances.cash_account_id` → `cash_accounts.id_cash_account`.
- `cash_ledger_entries.cash_account_id` → `cash_accounts.id_cash_account`.
- `cash_ledger_entries.finance_category_id` → `finance_categories.id_finance_category`.
- `cash_ledger_entries.transfer_id` → `cash_transfers.id_transfer`.
- `cash_receipts.cash_account_id` → `cash_accounts.id_cash_account`.
- `cash_receipts.finance_category_id` → `finance_categories.id_finance_category`.
- `cash_receipts.ledger_entry_id` → `cash_ledger_entries.id_ledger_entry`.
- `cash_transfers.from_account_id` → `cash_accounts.id_cash_account`.
- `cash_transfers.to_account_id` → `cash_accounts.id_cash_account`.

### Keuangan, target & analitik

- `finance_adjustments.id_pesanan` → `pesanan.id_pesanan`.
- `finance_alert_events.finance_alert_id` → `finance_alerts.id_finance_alert` — ON DELETE CASCADE.
- `finance_alert_reads.finance_alert_id` → `finance_alerts.id_finance_alert` — ON DELETE CASCADE.
- `finance_alerts.previous_alert_id` → `finance_alerts.id_finance_alert` — ON DELETE SET NULL.
- `finance_alerts.root_alert_id` → `finance_alerts.id_finance_alert` — ON DELETE SET NULL.
- `finance_alerts.rule_id` → `finance_alert_rules.id_finance_alert_rule` — ON DELETE SET NULL.
- `finance_budget_revisions.finance_budget_id` → `finance_budgets.id_finance_budget` — ON DELETE CASCADE.
- `finance_customer_advances.cash_receipt_id` → `cash_receipts.id_cash_receipt`.
- `finance_customer_advances.id_pesanan` → `pesanan.id_pesanan`.
- `finance_expense_approval_events.finance_expense_approval_id` → `finance_expense_approvals.id_finance_expense_approval` — ON DELETE CASCADE.
- `finance_reconciliation_events.finance_reconciliation_id` → `finance_reconciliations.id_finance_reconciliation` — ON DELETE CASCADE.
- `finance_refund_records.cash_ledger_entry_id` → `cash_ledger_entries.id_ledger_entry`.
- `finance_refund_records.id_pesanan` → `pesanan.id_pesanan`.
- `finance_refund_records.id_refund` → `refunds.id_refund`.
- `finance_revenue_recognitions.id_pesanan` → `pesanan.id_pesanan`.
- `finance_summary_runs.snapshot_id` → `finance_summary_snapshots.id_finance_summary_snapshot` — ON DELETE SET NULL.
- `finance_summary_runs.window_id` → `finance_summary_windows.id_finance_summary_window` — ON DELETE SET NULL.
- `finance_summary_snapshots.run_id` → `finance_summary_runs.id_finance_summary_run` — ON DELETE SET NULL.
- `finance_summary_snapshots.supersedes_snapshot_id` → `finance_summary_snapshots.id_finance_summary_snapshot` — ON DELETE SET NULL.
- `finance_summary_snapshots.window_id` → `finance_summary_windows.id_finance_summary_window` — ON DELETE CASCADE.
- `finance_summary_windows.current_snapshot_id` → `finance_summary_snapshots.id_finance_summary_snapshot` — ON DELETE SET NULL.
- `finance_target_revisions.finance_target_id` → `finance_targets.id_finance_target` — ON DELETE CASCADE.

### Identitas & otorisasi

- `model_has_permissions.permission_id` → `permissions.id` — ON DELETE CASCADE.
- `model_has_roles.role_id` → `roles.id` — ON DELETE CASCADE.
- `role_has_permissions.permission_id` → `permissions.id` — ON DELETE CASCADE.
- `role_has_permissions.role_id` → `roles.id` — ON DELETE CASCADE.
- `user_permission_overrides.user_id` → `users.id` — ON DELETE CASCADE.

### Infrastruktur, audit, dan konfigurasi

Tabel berikut ada di dump, tetapi tidak memiliki foreign key eksplisit yang tercantum: `app_settings`, `bi_audit_trails`, `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `personal_access_tokens`, `region_imports`, dan `sessions`.


## 5. Relasi otorisasi dan pivot

### 5.1 Role dan permission

Tabel pivot yang terlihat pada dump:
- `model_has_roles.role_id` → `roles.id`
- `model_has_permissions.permission_id` → `permissions.id`
- `role_has_permissions.role_id` → `roles.id`
- `role_has_permissions.permission_id` → `permissions.id`
- `user_permission_overrides.user_id` → `users.id`

`model_has_roles` dan `model_has_permissions` juga menggunakan pasangan kolom `model_type`/`model_id`. Karena target model bersifat polymorphic, dump tidak menetapkan foreign key langsung dari `model_id` ke `users.id`. Pemastian bahwa record tersebut mengarah ke model yang benar bergantung pada implementasi aplikasi.

### 5.2 Dampak pada integritas

Constraint pada pivot `role_has_permissions` memastikan role dan permission yang direferensikan tersedia. Untuk relasi polymorphic, database tidak dapat memastikan keberadaan record target hanya melalui FK tunggal.

## 6. Relasi logis tanpa foreign key eksplisit

Beberapa pola kolom dapat menunjukkan hubungan bisnis, tetapi **tidak dinyatakan sebagai FK dalam dump**. Contoh yang perlu diperhatikan:

| Tabel/kolom | Kemungkinan target logis | Catatan |
|---|---|---|
| `finance_customer_advances.customer_id` | `customers.id_customer` | Tidak ada FK eksplisit pada dump. |
| `finance_customer_advances.id_pembayaran` | `pembayaran.id_pembayaran` | Tidak ada FK eksplisit pada dump. |
| `finance_expense_approvals.id_pengeluaran` | `pengeluaran.id_pengeluaran` | Ada unique index, tetapi tidak ada FK eksplisit. |
| `finance_budgets.category_id` | kategori keuangan | Tidak ada FK eksplisit pada dump. |
| `finance_reconciliations.cash_account_id` | `cash_accounts.id_cash_account` | Kolom ada, tetapi tidak ada FK eksplisit pada dump. |
| `cash_ledger_entries.counterparty_account_id` | `cash_accounts.id_cash_account` | Tidak ada FK eksplisit pada dump. |
| `cash_receipts.source_type` / `source_id` | Beragam sumber | Pola referensi bertipe; bukan FK. |
| `cash_ledger_entries.source_type` / `source_id` | Beragam sumber | Pola referensi bertipe; bukan FK. |
| `finance_alerts.entity_type` / `entity_id` | Entitas bisnis terkait | Referensi bertipe; bukan FK. |
| `bi_audit_trails.entity_type` / `entity_id` | Entitas yang diaudit | Referensi audit generik; bukan FK. |

Daftar ini adalah hasil pembacaan nama kolom dan struktur tabel. Target logis harus dikonfirmasi dari model, migration, service, atau query aplikasi sebelum dianggap sebagai relasi resmi.

## 7. Aturan ON DELETE yang terlihat

Dump secara eksplisit menggunakan beberapa perilaku penghapusan:
- **CASCADE**: penghapusan parent turut menghapus child terkait, misalnya `pesanan` ke `detail_pesanan`, `pembayaran`, dan beberapa tabel riwayat; serta event ke parent event/record terkait.
- **SET NULL**: foreign key child dikosongkan ketika parent dihapus, misalnya referensi `pesanan` ke `customers` atau `users`, dan beberapa relasi alert.
- **Tidak disebutkan**: constraint tidak menyertakan klausa `ON DELETE` eksplisit; perilaku database mengikuti default engine untuk foreign key tersebut.

Jangan menyamakan `ON DELETE CASCADE` dengan soft delete Laravel. Soft delete umumnya memperbarui kolom seperti `deleted_at` dan tidak menjalankan aksi cascade database.
