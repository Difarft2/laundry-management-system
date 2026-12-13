# Database Schema --- Laundry Management Systemment Systemment System

  Informasi                         Keterangan
  --------------------------------- ----------------------------------
  Dokumen                           Database Schema
  Versi                             1.0
  DBMS pada header dump             MariaDB 13.1.2
  Storage engine                    InnoDB
  Character set / collation tabel   `utf8mb4` / `utf8mb4_unicode_ci`
  Jumlah tabel                      67
  Jumlah kolom                      904

## 1. Tujuan dan Cakupan

Dokumen ini menginventarisasi struktur tabel pada SQL dump: kolom,
deklarasi tipe data, primary key, unique key, index, dan foreign key
yang didefinisikan secara eksplisit. Dokumen ini menggambarkan snapshot
SQL yang diberikan, bukan jaminan bahwa seluruh struktur identik dengan
migration terbaru pada branch aplikasi.

Dump memuat 67 perintah `CREATE TABLE` dan tidak memuat `INSERT INTO`.
Karena itu, dokumen ini mendeskripsikan struktur, bukan isi data atau
jumlah record.

## 2. Cara Membaca

-   `PK`: primary key.
-   `UQ`: unique key.
-   `IDX`: index non-unique.
-   `FK`: foreign key eksplisit, termasuk aksi `ON DELETE` bila ada.
-   Deklarasi kolom mengikuti SQL dump, termasuk `NOT NULL`, `DEFAULT`,
    `AUTO_INCREMENT`, dan `ENUM`.
-   Relasi yang hanya diterapkan pada level aplikasi/model tidak
    disimpulkan sebagai foreign key.

## 3. Operasional laundry & layanan

### `layanan`

**Kolom**

-   `id_layanan` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_waktu_layanan` --- `bigint(20) unsigned DEFAULT NULL`
-   `nama_layanan` --- `varchar(100) NOT NULL`
-   `jenis_layanan` --- `enum('kiloan','satuan') NOT NULL`
-   `jenis_finishing` ---
    `enum('lipat','setrika','tanpa_finishing') NOT NULL DEFAULT 'lipat'`
-   `harga` --- `decimal(12,2) NOT NULL`
-   `deskripsi` --- `text DEFAULT NULL`
-   `is_active` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_layanan`

**Index** - `layanan_id_waktu_layanan_foreign`: `id_waktu_layanan`

**Foreign key** - `layanan_id_waktu_layanan_foreign`: `id_waktu_layanan`
→ `waktu_layanan`.`id_waktu_layanan`

**Engine:** `InnoDB`.

### `waktu_layanan`

**Kolom**

-   `id_waktu_layanan` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `nama_waktu` --- `varchar(100) NOT NULL`
-   `estimasi_hari` --- `smallint(5) unsigned NOT NULL`
-   `estimasi_min_jam` --- `smallint(5) unsigned DEFAULT NULL`
-   `estimasi_max_jam` --- `smallint(5) unsigned DEFAULT NULL`
-   `deskripsi` --- `text DEFAULT NULL`
-   `is_active` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_waktu_layanan`

**Unique key** - `waktu_layanan_nama_unique`: `nama_waktu`

**Engine:** `InnoDB`.

### `pesanan`

**Kolom**

-   `id_pesanan` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `customer_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `kode_pesanan` --- `varchar(50) NOT NULL`
-   `nama_pelanggan` --- `varchar(150) NOT NULL`
-   `no_hp` --- `varchar(20) NOT NULL`
-   `alamat` --- `text DEFAULT NULL`
-   `provinsi_code` --- `varchar(50) DEFAULT NULL`
-   `kota_kabupaten_code` --- `varchar(50) DEFAULT NULL`
-   `kecamatan_code` --- `varchar(50) DEFAULT NULL`
-   `tanggal_masuk` --- `datetime NOT NULL`
-   `estimasi_selesai` --- `datetime DEFAULT NULL`
-   `tanggal_selesai` --- `datetime DEFAULT NULL`
-   `status_pesanan` ---
    `enum('menunggu','diproses','finishing','siap_diambil','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu'`
-   `sub_status` --- `enum('siap_diambil') DEFAULT NULL`
-   `subtotal` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `diskon` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `tipe_diskon` --- `enum('persen','nominal') DEFAULT NULL`
-   `nilai_diskon` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `total_harga` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `catatan` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`
-   `fulfillment_type` ---
    `enum('delivery','dropoff','pickup_outlet') DEFAULT NULL`
-   `nama_penerima` --- `varchar(150) DEFAULT NULL`
-   `bukti_serah_terima` --- `varchar(255) DEFAULT NULL`
-   `completed_at` --- `timestamp NULL DEFAULT NULL`
-   `completed_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_pesanan`

**Unique key** - `pesanan_kode_pesanan_unique`: `kode_pesanan`

**Index** - `pesanan_id_user_foreign`: `id_user` -
`pesanan_status_pesanan_index`: `status_pesanan` -
`pesanan_tanggal_masuk_index`: `tanggal_masuk` -
`pesanan_customer_id_index`: `customer_id` -
`pesanan_completed_at_index`: `completed_at`

**Foreign key** - `pesanan_customer_id_foreign`: `customer_id` →
`customers`.`id_customer` (`ON DELETE SET`) - `pesanan_id_user_foreign`:
`id_user` → `users`.`id` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `detail_pesanan`

**Kolom**

-   `id_detail_pesanan` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `id_layanan` --- `bigint(20) unsigned NOT NULL`
-   `nama_layanan` --- `varchar(100) NOT NULL`
-   `harga_satuan` --- `decimal(12,2) NOT NULL`
-   `jumlah` --- `decimal(10,2) NOT NULL`
-   `satuan` --- `varchar(20) NOT NULL`
-   `subtotal` --- `decimal(12,2) NOT NULL`
-   `alokasi_diskon` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `netto` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `catatan` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_detail_pesanan`

**Index** - `detail_pesanan_id_layanan_foreign`: `id_layanan` -
`detail_pesanan_id_pesanan_index`: `id_pesanan`

**Foreign key** - `detail_pesanan_id_layanan_foreign`: `id_layanan` →
`layanan`.`id_layanan` - `detail_pesanan_id_pesanan_foreign`:
`id_pesanan` → `pesanan`.`id_pesanan` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `proses_laundry`

**Kolom**

-   `id_proses_laundry` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_detail_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `status_proses` ---
    `enum('menunggu','pencucian','pengeringan','finishing','selesai') NOT NULL DEFAULT 'menunggu'`
-   `mulai_proses` --- `datetime DEFAULT NULL`
-   `selesai_proses` --- `datetime DEFAULT NULL`
-   `catatan` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_proses_laundry`

**Unique key** - `proses_laundry_id_detail_pesanan_unique`:
`id_detail_pesanan`

**Index** - `proses_laundry_id_user_foreign`: `id_user` -
`proses_laundry_status_proses_index`: `status_proses`

**Foreign key** - `proses_laundry_id_detail_pesanan_foreign`:
`id_detail_pesanan` → `detail_pesanan`.`id_detail_pesanan`
(`ON DELETE CASCADE`) - `proses_laundry_id_user_foreign`: `id_user` →
`users`.`id` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `riwayat_proses_laundry`

**Kolom**

-   `id_riwayat_proses_laundry` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_proses_laundry` --- `bigint(20) unsigned NOT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `status_sebelumnya` --- `varchar(50) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(50) NOT NULL`
-   `keterangan` --- `text DEFAULT NULL`
-   `tanggal_perubahan` --- `datetime NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_riwayat_proses_laundry`

**Index** - `riwayat_proses_laundry_id_proses_laundry_foreign`:
`id_proses_laundry` - `riwayat_proses_laundry_id_user_foreign`:
`id_user` - `riwayat_proses_laundry_tanggal_perubahan_index`:
`tanggal_perubahan`

**Foreign key** - `riwayat_proses_laundry_id_proses_laundry_foreign`:
`id_proses_laundry` → `proses_laundry`.`id_proses_laundry`
(`ON DELETE CASCADE`) - `riwayat_proses_laundry_id_user_foreign`:
`id_user` → `users`.`id` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `riwayat_status_pesanan`

**Kolom**

-   `id_riwayat_status_pesanan` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `status_sebelumnya` --- `varchar(50) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(50) NOT NULL`
-   `keterangan` --- `text DEFAULT NULL`
-   `tanggal_perubahan` --- `datetime NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_riwayat_status_pesanan`

**Index** - `riwayat_status_pesanan_id_pesanan_foreign`: `id_pesanan` -
`riwayat_status_pesanan_id_user_foreign`: `id_user` -
`riwayat_status_pesanan_tanggal_perubahan_index`: `tanggal_perubahan`

**Foreign key** - `riwayat_status_pesanan_id_pesanan_foreign`:
`id_pesanan` → `pesanan`.`id_pesanan` (`ON DELETE CASCADE`) -
`riwayat_status_pesanan_id_user_foreign`: `id_user` → `users`.`id`
(`ON DELETE SET`)

**Engine:** `InnoDB`.

## 3. Pelanggan & wilayah

### `customers`

**Kolom**

-   `id_customer` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_customer` --- `varchar(50) NOT NULL`
-   `nama_customer` --- `varchar(150) NOT NULL`
-   `no_hp` --- `varchar(20) NOT NULL`
-   `alamat` --- `text DEFAULT NULL`
-   `provinsi_code` --- `varchar(50) DEFAULT NULL`
-   `kota_kabupaten_code` --- `varchar(50) DEFAULT NULL`
-   `kecamatan_code` --- `varchar(50) DEFAULT NULL`
-   `status_validasi` ---
    `enum('aktif','perlu_ditinjau','ditolak') NOT NULL DEFAULT 'aktif'`
-   `sumber` --- `enum('v2','mapping') NOT NULL DEFAULT 'v2'`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_customer`

**Unique key** - `customers_kode_customer_unique`: `kode_customer`

**Index** - `customers_status_validasi_no_hp_index`:
`` status_validasi`,`no_hp `` - `customers_kecamatan_code_index`:
`kecamatan_code`

**Engine:** `InnoDB`.

### `customer_mapping_reviews`

**Kolom**

-   `id_mapping_review` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned DEFAULT NULL`
-   `no_hp` --- `varchar(20) NOT NULL`
-   `nama_sumber` --- `varchar(150) DEFAULT NULL`
-   `candidate_customer_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `status` ---
    `enum('perlu_ditinjau','disetujui','ditolak') NOT NULL DEFAULT 'perlu_ditinjau'`
-   `alasan` --- `text DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `reviewed_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `reviewed_at` --- `timestamp NULL DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_mapping_review`

**Index** - `customer_mapping_reviews_candidate_customer_id_foreign`:
`candidate_customer_id` - `customer_mapping_reviews_status_no_hp_index`:
`` status`,`no_hp ``

**Foreign key** -
`customer_mapping_reviews_candidate_customer_id_foreign`:
`candidate_customer_id` → `customers`.`id_customer` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `regions`

**Kolom**

-   `id_region` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `code` --- `varchar(50) NOT NULL`
-   `nama` --- `varchar(150) NOT NULL`
-   `level` ---
    `enum('provinsi','kota_kabupaten','kecamatan','desa') NOT NULL`
-   `parent_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `source` --- `varchar(100) NOT NULL`
-   `version` --- `varchar(50) NOT NULL`
-   `aktif` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `imported_at` --- `timestamp NULL DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_region`

**Unique key** - `regions_code_unique`: `code`

**Index** - `regions_parent_id_foreign`: `parent_id` -
`regions_level_parent_id_index`: `` level`,`parent_id ``

**Foreign key** - `regions_parent_id_foreign`: `parent_id` →
`regions`.`id_region`

**Engine:** `InnoDB`.

### `region_imports`

**Kolom**

-   `id_region_import` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `source` --- `varchar(100) NOT NULL`
-   `version` --- `varchar(50) NOT NULL`
-   `imported_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `row_count` --- `int(10) unsigned NOT NULL DEFAULT 0`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_region_import`

**Unique key** - `region_imports_source_version_unique`:
`` source`,`version ``

**Engine:** `InnoDB`.

## 3. Antar-jemput

### `antar_jemput`

**Kolom**

-   `id_antar_jemput` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned DEFAULT NULL`
-   `sumber` ---
    `enum('internal','landing') NOT NULL DEFAULT 'internal'`
-   `landing_reference` --- `varchar(100) DEFAULT NULL`
-   `id_kurir` --- `bigint(20) unsigned DEFAULT NULL`
-   `jenis_antar_jemput` ---
    `enum('penjemputan','pengantaran') NOT NULL`
-   `status_antar_jemput` ---
    `enum('menunggu_verifikasi','menunggu','ditugaskan','menuju_lokasi','menuju_laundry','pakaian_sampai_laundry','barang_diambil','barang_diantar','selesai','gagal') NOT NULL DEFAULT 'menunggu'`
-   `alamat_tujuan` --- `text NOT NULL`
-   `provinsi_code` --- `varchar(50) DEFAULT NULL`
-   `kota_kabupaten_code` --- `varchar(50) DEFAULT NULL`
-   `kecamatan_code` --- `varchar(50) DEFAULT NULL`
-   `nama_penerima` --- `varchar(150) DEFAULT NULL`
-   `no_hp_penerima` --- `varchar(20) DEFAULT NULL`
-   `jadwal` --- `datetime DEFAULT NULL`
-   `biaya_aktual` --- `decimal(15,2) DEFAULT NULL`
-   `tanggal_selesai` --- `datetime DEFAULT NULL`
-   `catatan` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`
-   `verified_at` --- `timestamp NULL DEFAULT NULL`
-   `verified_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_antar_jemput`

**Unique key** - `antar_jemput_pesanan_jenis_unique`:
`` id_pesanan`,`jenis_antar_jemput ``

**Index** - `antar_jemput_id_kurir_foreign`: `id_kurir` -
`antar_jemput_status_antar_jemput_index`: `status_antar_jemput` -
`antar_jemput_jenis_antar_jemput_index`: `jenis_antar_jemput` -
`antar_jemput_kecamatan_code_index`: `kecamatan_code`

**Foreign key** - `antar_jemput_id_kurir_foreign`: `id_kurir` →
`users`.`id` (`ON DELETE SET`) - `antar_jemput_id_pesanan_foreign`:
`id_pesanan` → `pesanan`.`id_pesanan` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `riwayat_antar_jemput`

**Kolom**

-   `id_riwayat_antar_jemput` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_antar_jemput` --- `bigint(20) unsigned NOT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `status_sebelumnya` --- `varchar(50) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(50) NOT NULL`
-   `keterangan` --- `text DEFAULT NULL`
-   `tanggal_perubahan` --- `datetime NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_riwayat_antar_jemput`

**Index** - `riwayat_antar_jemput_id_antar_jemput_foreign`:
`id_antar_jemput` - `riwayat_antar_jemput_id_user_foreign`: `id_user` -
`riwayat_antar_jemput_tanggal_perubahan_index`: `tanggal_perubahan`

**Foreign key** - `riwayat_antar_jemput_id_antar_jemput_foreign`:
`id_antar_jemput` → `antar_jemput`.`id_antar_jemput`
(`ON DELETE CASCADE`) - `riwayat_antar_jemput_id_user_foreign`:
`id_user` → `users`.`id` (`ON DELETE SET`)

**Engine:** `InnoDB`.

## 3. Pembayaran & refund

### `metode_pembayaran`

**Kolom**

-   `id_metode_pembayaran` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `nama_metode` --- `varchar(100) NOT NULL`
-   `kode` --- `varchar(50) NOT NULL`
-   `deskripsi` --- `text DEFAULT NULL`
-   `is_active` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_metode_pembayaran`

**Unique key** - `metode_pembayaran_kode_unique`: `kode`

**Engine:** `InnoDB`.

### `pembayaran`

**Kolom**

-   `id_pembayaran` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `id_metode_pembayaran` --- `bigint(20) unsigned NOT NULL`
-   `kode_metode` --- `varchar(50) DEFAULT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `kode_pembayaran` --- `varchar(50) NOT NULL`
-   `idempotency_key` --- `varchar(36) DEFAULT NULL`
-   `id_percobaan` --- `char(36) DEFAULT NULL`
-   `parent_attempt_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `attempt_no` --- `int(10) unsigned NOT NULL DEFAULT 1`
-   `is_latest_attempt` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `sumber` --- `enum('v1','v2') NOT NULL DEFAULT 'v1'`
-   `payload_hash` --- `varchar(64) DEFAULT NULL`
-   `amount_received` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `amount_applied` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `change_amount` --- `decimal(12,2) NOT NULL DEFAULT 0.00`
-   `jumlah_bayar` --- `decimal(12,2) NOT NULL`
-   `jenis_pembayaran` --- `enum('dp','angsuran','pelunasan') NOT NULL`
-   `status_pembayaran` ---
    `enum('berhasil','menunggu','dibatalkan','kedaluwarsa') NOT NULL DEFAULT 'berhasil'`
-   `tanggal_pembayaran` --- `datetime DEFAULT NULL`
-   `catatan` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`
-   `expires_at` --- `timestamp NULL DEFAULT NULL`
-   `expired_at` --- `timestamp NULL DEFAULT NULL`
-   `expired_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `verified_at` --- `timestamp NULL DEFAULT NULL`
-   `verified_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `rejected_at` --- `timestamp NULL DEFAULT NULL`
-   `rejected_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `rejection_reason` --- `text DEFAULT NULL`
-   `reopened_at` --- `timestamp NULL DEFAULT NULL`
-   `reopened_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `reopen_reason` --- `text DEFAULT NULL`
-   `reopen_count` --- `int(10) unsigned NOT NULL DEFAULT 0`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_pembayaran`

**Unique key** - `pembayaran_kode_pembayaran_unique`:
`kode_pembayaran` - `pembayaran_idempotency_key_unique`:
`idempotency_key` - `pembayaran_id_percobaan_unique`: `id_percobaan`

**Index** - `pembayaran_id_metode_pembayaran_foreign`:
`id_metode_pembayaran` - `pembayaran_id_user_foreign`: `id_user` -
`pembayaran_id_pesanan_index`: `id_pesanan` -
`pembayaran_status_pembayaran_index`: `status_pembayaran` -
`pembayaran_parent_attempt_id_foreign`: `parent_attempt_id` -
`pembayaran_id_pesanan_is_latest_attempt_index`:
`` id_pesanan`,`is_latest_attempt `` -
`pembayaran_status_pembayaran_expires_at_index`:
`` status_pembayaran`,`expires_at ``

**Foreign key** - `pembayaran_id_metode_pembayaran_foreign`:
`id_metode_pembayaran` → `metode_pembayaran`.`id_metode_pembayaran` -
`pembayaran_id_pesanan_foreign`: `id_pesanan` → `pesanan`.`id_pesanan`
(`ON DELETE CASCADE`) - `pembayaran_id_user_foreign`: `id_user` →
`users`.`id` (`ON DELETE SET`) - `pembayaran_parent_attempt_id_foreign`:
`parent_attempt_id` → `pembayaran`.`id_pembayaran` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `payment_attempt_events`

**Kolom**

-   `id_attempt_event` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pembayaran` --- `bigint(20) unsigned NOT NULL`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `action` ---
    `enum('created','expired','retried','verified','rejected','reopened','refunded','voided') NOT NULL`
-   `status_sebelumnya` --- `varchar(30) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(30) DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_attempt_event`

**Index** - `payment_attempt_events_id_pesanan_foreign`: `id_pesanan` -
`payment_attempt_events_id_pembayaran_occurred_at_index`:
`` id_pembayaran`,`occurred_at ``

**Foreign key** - `payment_attempt_events_id_pembayaran_foreign`:
`id_pembayaran` → `pembayaran`.`id_pembayaran` (`ON DELETE CASCADE`) -
`payment_attempt_events_id_pesanan_foreign`: `id_pesanan` →
`pesanan`.`id_pesanan` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `payment_reconciliations`

**Kolom**

-   `id_rekonsiliasi` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `total_harga` --- `decimal(15,2) NOT NULL`
-   `total_applied` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `piutang` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `status` ---
    `enum('seimbang','kurang','lebih') NOT NULL DEFAULT 'kurang'`
-   `calculated_at` --- `timestamp NOT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_rekonsiliasi`

**Unique key** - `payment_reconciliations_id_pesanan_unique`:
`id_pesanan`

**Foreign key** - `payment_reconciliations_id_pesanan_foreign`:
`id_pesanan` → `pesanan`.`id_pesanan` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `refunds`

**Kolom**

-   `id_refund` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_refund` --- `varchar(50) NOT NULL`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `id_pembayaran` --- `bigint(20) unsigned DEFAULT NULL`
-   `jenis_refund` ---
    `enum('pembayaran','expired_funds') NOT NULL DEFAULT 'pembayaran'`
-   `nominal` --- `decimal(15,2) NOT NULL`
-   `metode` --- `varchar(50) NOT NULL`
-   `status` ---
    `enum('diajukan','disetujui','ditolak','dibayarkan','void') NOT NULL DEFAULT 'diajukan'`
-   `alasan` --- `text NOT NULL`
-   `evidence_type` --- `varchar(50) DEFAULT NULL`
-   `evidence_reference` --- `varchar(100) DEFAULT NULL`
-   `evidence_detail` --- `text DEFAULT NULL`
-   `verified_amount` --- `decimal(15,2) DEFAULT NULL`
-   `verified_at` --- `timestamp NULL DEFAULT NULL`
-   `verified_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `reference_number` --- `varchar(100) DEFAULT NULL`
-   `requested_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `approved_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `approved_at` --- `timestamp NULL DEFAULT NULL`
-   `rejected_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `rejected_at` --- `timestamp NULL DEFAULT NULL`
-   `paid_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `paid_at` --- `timestamp NULL DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_refund`

**Unique key** - `refunds_kode_refund_unique`: `kode_refund`

**Index** - `refunds_id_pesanan_foreign`: `id_pesanan` -
`refunds_id_pembayaran_foreign`: `id_pembayaran` -
`refunds_status_paid_at_index`: `` status`,`paid_at `` -
`refunds_jenis_refund_index`: `jenis_refund`

**Foreign key** - `refunds_id_pembayaran_foreign`: `id_pembayaran` →
`pembayaran`.`id_pembayaran` (`ON DELETE SET`) -
`refunds_id_pesanan_foreign`: `id_pesanan` → `pesanan`.`id_pesanan`

**Engine:** `InnoDB`.

### `refund_events`

**Kolom**

-   `id_refund_event` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_refund` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(50) NOT NULL`
-   `status_sebelumnya` --- `varchar(30) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(30) DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_refund_event`

**Index** - `refund_events_id_refund_occurred_at_index`:
`` id_refund`,`occurred_at ``

**Foreign key** - `refund_events_id_refund_foreign`: `id_refund` →
`refunds`.`id_refund` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

## 3. Keuangan & kas

### `cash_accounts`

**Kolom**

-   `id_cash_account` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_akun` --- `varchar(30) NOT NULL`
-   `nama_akun` --- `varchar(120) NOT NULL`
-   `tipe_akun` --- `varchar(30) NOT NULL`
-   `deskripsi` --- `text DEFAULT NULL`
-   `is_default` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `is_active` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `updated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_cash_account`

**Unique key** - `cash_accounts_kode_akun_unique`: `kode_akun`

**Index** - `cash_accounts_is_active_tipe_akun_index`:
`` is_active`,`tipe_akun `` - `cash_accounts_nama_akun_index`:
`nama_akun`

**Engine:** `InnoDB`.

### `cash_account_opening_balances`

**Kolom**

-   `id_opening_balance` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `cash_account_id` --- `bigint(20) unsigned NOT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `effective_date` --- `date NOT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'active'`
-   `superseded_by_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `corrected_from_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `evidence_ref` --- `varchar(255) DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned NOT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `recorded_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_opening_balance`

**Index** -
`cash_account_opening_balances_cash_account_id_status_index`:
`` cash_account_id`,`status `` -
`cash_account_opening_balances_effective_date_index`: `effective_date`

**Foreign key** -
`cash_account_opening_balances_cash_account_id_foreign`:
`cash_account_id` → `cash_accounts`.`id_cash_account`

**Engine:** `InnoDB`.

### `cash_ledger_entries`

**Kolom**

-   `id_ledger_entry` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `cash_account_id` --- `bigint(20) unsigned NOT NULL`
-   `direction` --- `varchar(10) NOT NULL`
-   `entry_type` --- `varchar(30) NOT NULL`
-   `source_type` --- `varchar(60) NOT NULL`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_ref` --- `varchar(120) DEFAULT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `occurred_at` --- `datetime NOT NULL`
-   `finance_category_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `counterparty_account_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `transfer_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `description` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'posted'`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_ledger_entry`

**Unique key** - `uq_cash_ledger_idempotency_key`: `idempotency_key`

**Index** - `cash_ledger_entries_finance_category_id_foreign`:
`finance_category_id` -
`cash_ledger_entries_cash_account_id_occurred_at_index`:
`` cash_account_id`,`occurred_at `` -
`cash_ledger_entries_source_type_source_id_index`:
`` source_type`,`source_id `` -
`cash_ledger_entries_entry_type_status_index`:
`` entry_type`,`status `` - `cash_ledger_entries_transfer_id_index`:
`transfer_id`

**Foreign key** - `cash_ledger_entries_cash_account_id_foreign`:
`cash_account_id` → `cash_accounts`.`id_cash_account` -
`cash_ledger_entries_finance_category_id_foreign`: `finance_category_id`
→ `finance_categories`.`id_finance_category` -
`cash_ledger_entries_transfer_id_foreign`: `transfer_id` →
`cash_transfers`.`id_transfer`

**Engine:** `InnoDB`.

### `cash_receipts`

**Kolom**

-   `id_cash_receipt` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_receipt` --- `varchar(40) NOT NULL`
-   `cash_account_id` --- `bigint(20) unsigned NOT NULL`
-   `finance_category_id` --- `bigint(20) unsigned NOT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `received_at` --- `datetime NOT NULL`
-   `source_type` --- `varchar(60) NOT NULL DEFAULT 'manual'`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `reference` --- `varchar(120) DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `description` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'posted'`
-   `ledger_entry_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_cash_receipt`

**Unique key** - `cash_receipts_kode_receipt_unique`: `kode_receipt` -
`uq_cash_receipts_idempotency_key`: `idempotency_key`

**Index** - `cash_receipts_ledger_entry_id_foreign`: `ledger_entry_id` -
`cash_receipts_cash_account_id_received_at_index`:
`` cash_account_id`,`received_at `` -
`cash_receipts_finance_category_id_received_at_index`:
`` finance_category_id`,`received_at `` -
`cash_receipts_source_type_source_id_index`:
`` source_type`,`source_id ``

**Foreign key** - `cash_receipts_cash_account_id_foreign`:
`cash_account_id` → `cash_accounts`.`id_cash_account` -
`cash_receipts_finance_category_id_foreign`: `finance_category_id` →
`finance_categories`.`id_finance_category` -
`cash_receipts_ledger_entry_id_foreign`: `ledger_entry_id` →
`cash_ledger_entries`.`id_ledger_entry`

**Engine:** `InnoDB`.

### `cash_transfers`

**Kolom**

-   `id_transfer` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_transfer` --- `varchar(40) NOT NULL`
-   `from_account_id` --- `bigint(20) unsigned NOT NULL`
-   `to_account_id` --- `bigint(20) unsigned NOT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `occurred_at` --- `datetime NOT NULL`
-   `description` --- `text DEFAULT NULL`
-   `reference` --- `varchar(120) DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'posted'`
-   `out_ledger_entry_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `in_ledger_entry_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_transfer`

**Unique key** - `cash_transfers_kode_transfer_unique`:
`kode_transfer` - `uq_cash_transfers_idempotency_key`: `idempotency_key`

**Index** - `cash_transfers_from_account_id_occurred_at_index`:
`` from_account_id`,`occurred_at `` -
`cash_transfers_to_account_id_occurred_at_index`:
`` to_account_id`,`occurred_at ``

**Foreign key** - `cash_transfers_from_account_id_foreign`:
`from_account_id` → `cash_accounts`.`id_cash_account` -
`cash_transfers_to_account_id_foreign`: `to_account_id` →
`cash_accounts`.`id_cash_account`

**Engine:** `InnoDB`.

### `expense_categories`

**Kolom**

-   `id_kategori` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_kategori` --- `varchar(50) NOT NULL`
-   `nama_kategori` --- `varchar(100) NOT NULL`
-   `aktif` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_kategori`

**Unique key** - `expense_categories_kode_kategori_unique`:
`kode_kategori` - `expense_categories_nama_kategori_unique`:
`nama_kategori`

**Engine:** `InnoDB`.

### `expense_payments`

**Kolom**

-   `id_expense_payment` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pengeluaran` --- `bigint(20) unsigned NOT NULL`
-   `cash_account_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `paid_at` --- `datetime NOT NULL`
-   `payment_method` --- `varchar(60) DEFAULT NULL`
-   `reference` --- `varchar(120) DEFAULT NULL`
-   `evidence` --- `varchar(255) DEFAULT NULL`
-   `note` --- `text DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'posted'`
-   `ledger_entry_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_expense_payment`

**Unique key** - `uq_expense_payments_idempotency_key`:
`idempotency_key`

**Index** - `expense_payments_ledger_entry_id_foreign`:
`ledger_entry_id` - `expense_payments_id_pengeluaran_paid_at_index`:
`` id_pengeluaran`,`paid_at `` -
`expense_payments_cash_account_id_paid_at_index`:
`` cash_account_id`,`paid_at ``

**Foreign key** - `expense_payments_cash_account_id_foreign`:
`cash_account_id` → `cash_accounts`.`id_cash_account` -
`expense_payments_id_pengeluaran_foreign`: `id_pengeluaran` →
`pengeluaran`.`id_pengeluaran` -
`expense_payments_ledger_entry_id_foreign`: `ledger_entry_id` →
`cash_ledger_entries`.`id_ledger_entry`

**Engine:** `InnoDB`.

### `expense_status_histories`

**Kolom**

-   `id_expense_status_history` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pengeluaran` --- `bigint(20) unsigned NOT NULL`
-   `status_sebelumnya` --- `varchar(30) DEFAULT NULL`
-   `status_selanjutnya` --- `varchar(30) NOT NULL`
-   `biaya_benar_dikeluarkan` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `tidak_dapat_dikembalikan` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `bukti_biaya` --- `varchar(255) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_expense_status_history`

**Index** - `expense_status_histories_id_pengeluaran_occurred_at_index`:
`` id_pengeluaran`,`occurred_at ``

**Foreign key** - `expense_status_histories_id_pengeluaran_foreign`:
`id_pengeluaran` → `pengeluaran`.`id_pengeluaran` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `pengeluaran`

**Kolom**

-   `id_pengeluaran` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_pengeluaran` --- `varchar(50) NOT NULL`
-   `kategori` --- `varchar(100) NOT NULL`
-   `kategori_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_type` --- `varchar(80) DEFAULT NULL`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_component` --- `varchar(80) DEFAULT NULL`
-   `is_automatic` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `status_pengeluaran` ---
    `enum('berlaku','dibatalkan') NOT NULL DEFAULT 'berlaku'`
-   `payment_status` ---
    `varchar(30) NOT NULL DEFAULT 'unverified_historical'`
-   `approval_status` --- `varchar(30) DEFAULT NULL`
-   `approval_required` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `approved_at` --- `timestamp NULL DEFAULT NULL`
-   `approved_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `paid_amount` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `paid_at` --- `datetime DEFAULT NULL`
-   `payment_verified` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `payment_verified_at` --- `timestamp NULL DEFAULT NULL`
-   `payment_verified_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `payment_evidence` --- `varchar(255) DEFAULT NULL`
-   `payment_note` --- `text DEFAULT NULL`
-   `last_payment_at` --- `datetime DEFAULT NULL`
-   `biaya_benar_dikeluarkan` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `tidak_dapat_dikembalikan` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `bukti_biaya` --- `varchar(255) DEFAULT NULL`
-   `duplicate_key` --- `varchar(255) DEFAULT NULL`
-   `deskripsi` --- `varchar(255) DEFAULT NULL`
-   `jumlah` --- `decimal(15,2) NOT NULL`
-   `tanggal` --- `date NOT NULL`
-   `id_user` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`
-   `status_changed_at` --- `timestamp NULL DEFAULT NULL`
-   `status_changed_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `status_reason` --- `text DEFAULT NULL`
-   `void_at` --- `timestamp NULL DEFAULT NULL`
-   `void_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `void_reason` --- `text DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_pengeluaran`

**Unique key** - `pengeluaran_kode_pengeluaran_unique`:
`kode_pengeluaran` - `pengeluaran_duplicate_key_unique`: `duplicate_key`

**Index** - `pengeluaran_id_user_foreign`: `id_user` -
`pengeluaran_tanggal_kategori_index`: `` tanggal`,`kategori `` -
`pengeluaran_kategori_id_foreign`: `kategori_id` -
`pengeluaran_source_type_source_id_index`:
`` source_type`,`source_id `` - `pengeluaran_status_pengeluaran_index`:
`status_pengeluaran` - `pengeluaran_payment_status_idx`:
`payment_status` - `pengeluaran_paid_at_idx`: `paid_at`

**Foreign key** - `pengeluaran_id_user_foreign`: `id_user` →
`users`.`id` (`ON DELETE SET`) - `pengeluaran_kategori_id_foreign`:
`kategori_id` → `expense_categories`.`id_kategori` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `finance_adjustments`

**Kolom**

-   `id_adjustment` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_adjustment` --- `varchar(40) NOT NULL`
-   `id_pesanan` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_type` --- `varchar(60) NOT NULL DEFAULT 'order'`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_period_date` --- `date DEFAULT NULL`
-   `correction_period_date` --- `date NOT NULL`
-   `adjustment_type` --- `varchar(40) NOT NULL`
-   `field_name` --- `varchar(120) DEFAULT NULL`
-   `before_value` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `after_value` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `delta_value` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `affects_revenue` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `affects_receivable` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `affects_cash` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `reason` --- `text NOT NULL`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'submitted'`
-   `submitted_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `submitted_by_name` --- `varchar(150) DEFAULT NULL`
-   `submitted_at` --- `datetime DEFAULT NULL`
-   `approved_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `approved_by_name` --- `varchar(150) DEFAULT NULL`
-   `approved_at` --- `datetime DEFAULT NULL`
-   `applied_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `applied_by_name` --- `varchar(150) DEFAULT NULL`
-   `applied_at` --- `datetime DEFAULT NULL`
-   `rejected_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `rejected_by_name` --- `varchar(150) DEFAULT NULL`
-   `rejected_at` --- `datetime DEFAULT NULL`
-   `rejection_reason` --- `text DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_adjustment`

**Unique key** - `finance_adjustments_kode_adjustment_unique`:
`kode_adjustment` - `finance_adjustments_idempotency_key_unique`:
`idempotency_key`

**Index** - `finance_adjustments_status_correction_period_date_index`:
`` status`,`correction_period_date `` -
`finance_adjustments_id_pesanan_status_index`: `` id_pesanan`,`status ``

**Foreign key** - `finance_adjustments_id_pesanan_foreign`: `id_pesanan`
→ `pesanan`.`id_pesanan`

**Engine:** `InnoDB`.

### `finance_customer_advances`

**Kolom**

-   `id_customer_advance` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned DEFAULT NULL`
-   `customer_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `cash_receipt_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `id_pembayaran` --- `bigint(20) unsigned DEFAULT NULL`
-   `source_type` --- `varchar(60) NOT NULL DEFAULT 'cash_receipt'`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `amount_received` --- `decimal(15,2) NOT NULL`
-   `amount_allocated` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `amount_refunded` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `amount_remaining` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'outstanding'`
-   `received_at` --- `datetime NOT NULL`
-   `allocated_at` --- `datetime DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) NOT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_customer_advance`

**Unique key** - `finance_customer_advances_idempotency_key_unique`:
`idempotency_key`

**Index** - `finance_customer_advances_cash_receipt_id_foreign`:
`cash_receipt_id` - `finance_customer_advances_id_pesanan_status_index`:
`` id_pesanan`,`status `` -
`finance_customer_advances_customer_id_status_index`:
`` customer_id`,`status `` -
`finance_customer_advances_received_at_status_index`:
`` received_at`,`status ``

**Foreign key** - `finance_customer_advances_cash_receipt_id_foreign`:
`cash_receipt_id` → `cash_receipts`.`id_cash_receipt` -
`finance_customer_advances_id_pesanan_foreign`: `id_pesanan` →
`pesanan`.`id_pesanan`

**Engine:** `InnoDB`.

### `finance_expense_approvals`

**Kolom**

-   `id_finance_expense_approval` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pengeluaran` --- `bigint(20) unsigned NOT NULL`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'pending'`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `category_name` --- `varchar(150) DEFAULT NULL`
-   `is_sensitive_category` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `threshold_amount` --- `decimal(15,2) DEFAULT NULL`
-   `threshold_reason` --- `varchar(255) DEFAULT NULL`
-   `requested_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `requested_by_name` --- `varchar(150) DEFAULT NULL`
-   `requested_at` --- `timestamp NULL DEFAULT NULL`
-   `decided_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `decided_by_name` --- `varchar(150) DEFAULT NULL`
-   `decided_at` --- `timestamp NULL DEFAULT NULL`
-   `decision_reason` --- `text DEFAULT NULL`
-   `evidence_ref` --- `varchar(255) DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_expense_approval`

**Unique key** - `finance_expense_approvals_pengeluaran_unique`:
`id_pengeluaran`

**Index** - `finance_expense_approvals_status_requested_at_index`:
`` status`,`requested_at ``

**Engine:** `InnoDB`.

### `finance_expense_approval_events`

**Kolom**

-   `id_finance_expense_approval_event` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_expense_approval_id` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(30) NOT NULL`
-   `from_status` --- `varchar(30) DEFAULT NULL`
-   `to_status` --- `varchar(30) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_expense_approval_event`

**Index** - `finance_expense_approval_events_fk`:
`finance_expense_approval_id`

**Foreign key** - `finance_expense_approval_events_fk`:
`finance_expense_approval_id` →
`finance_expense_approvals`.`id_finance_expense_approval`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `finance_refund_records`

**Kolom**

-   `id_finance_refund_record` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_refund` --- `bigint(20) unsigned NOT NULL`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'approved_unpaid'`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `approved_at` --- `datetime DEFAULT NULL`
-   `paid_at` --- `datetime DEFAULT NULL`
-   `cash_ledger_entry_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `revenue_deduction_idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `cash_out_idempotency_key` --- `varchar(120) DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_refund_record`

**Unique key** - `finance_refund_records_id_refund_unique`:
`id_refund` -
`finance_refund_records_revenue_deduction_idempotency_key_unique`:
`revenue_deduction_idempotency_key` -
`finance_refund_records_cash_out_idempotency_key_unique`:
`cash_out_idempotency_key`

**Index** - `finance_refund_records_id_pesanan_foreign`: `id_pesanan` -
`finance_refund_records_cash_ledger_entry_id_foreign`:
`cash_ledger_entry_id` -
`finance_refund_records_status_approved_at_index`:
`` status`,`approved_at `` -
`finance_refund_records_status_paid_at_index`: `` status`,`paid_at ``

**Foreign key** - `finance_refund_records_cash_ledger_entry_id_foreign`:
`cash_ledger_entry_id` → `cash_ledger_entries`.`id_ledger_entry` -
`finance_refund_records_id_pesanan_foreign`: `id_pesanan` →
`pesanan`.`id_pesanan` - `finance_refund_records_id_refund_foreign`:
`id_refund` → `refunds`.`id_refund`

**Engine:** `InnoDB`.

### `finance_revenue_recognitions`

**Kolom**

-   `id_revenue_recognition` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `id_pesanan` --- `bigint(20) unsigned NOT NULL`
-   `recognized_at` --- `datetime NOT NULL`
-   `period_date` --- `date NOT NULL`
-   `gross_amount` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `discount_amount` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `net_amount` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'posted'`
-   `source_type` --- `varchar(60) NOT NULL DEFAULT 'order_completion'`
-   `source_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `idempotency_key` --- `varchar(120) NOT NULL`
-   `reversal_of_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `adjustment_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_revenue_recognition`

**Unique key** - `finance_revenue_recognitions_idempotency_key_unique`:
`idempotency_key`

**Index** - `finance_revenue_recognitions_id_pesanan_status_index`:
`` id_pesanan`,`status `` -
`finance_revenue_recognitions_period_date_status_index`:
`` period_date`,`status `` -
`finance_revenue_recognitions_recognized_at_status_index`:
`` recognized_at`,`status ``

**Foreign key** - `finance_revenue_recognitions_id_pesanan_foreign`:
`id_pesanan` → `pesanan`.`id_pesanan`

**Engine:** `InnoDB`.

### `finance_reconciliations`

**Kolom**

-   `id_finance_reconciliation` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `cash_account_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `scope` --- `varchar(30) NOT NULL`
-   `period_start` --- `date NOT NULL`
-   `period_end` --- `date NOT NULL`
-   `system_balance` --- `decimal(15,2) NOT NULL`
-   `actual_balance` --- `decimal(15,2) NOT NULL`
-   `difference_amount` --- `decimal(15,2) NOT NULL`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'open'`
-   `reason` --- `text DEFAULT NULL`
-   `notes` --- `text DEFAULT NULL`
-   `evidence_ref` --- `varchar(255) DEFAULT NULL`
-   `correction_ref` --- `varchar(255) DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `resolved_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `resolved_by_name` --- `varchar(150) DEFAULT NULL`
-   `resolved_at` --- `timestamp NULL DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_reconciliation`

**Index** - `finance_reconciliations_account_period_idx`:
`` cash_account_id`,`period_start`,`period_end `` -
`finance_reconciliations_scope_status_index`: `` scope`,`status ``

**Engine:** `InnoDB`.

### `finance_reconciliation_events`

**Kolom**

-   `id_finance_reconciliation_event` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_reconciliation_id` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(30) NOT NULL`
-   `from_status` --- `varchar(30) DEFAULT NULL`
-   `to_status` --- `varchar(30) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_reconciliation_event`

**Index** - `finance_reconciliation_events_fk`:
`finance_reconciliation_id`

**Foreign key** - `finance_reconciliation_events_fk`:
`finance_reconciliation_id` →
`finance_reconciliations`.`id_finance_reconciliation`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `finance_categories`

**Kolom**

-   `id_finance_category` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `kode_kategori` --- `varchar(30) NOT NULL`
-   `nama_kategori` --- `varchar(120) NOT NULL`
-   `jenis` --- `varchar(30) NOT NULL`
-   `sumber` --- `varchar(30) NOT NULL DEFAULT 'manual'`
-   `is_active` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `is_locked` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `deskripsi` --- `text DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_category`

**Unique key** - `finance_categories_kode_kategori_unique`:
`kode_kategori`

**Index** - `finance_categories_jenis_is_active_index`:
`` jenis`,`is_active ``

**Engine:** `InnoDB`.

### `finance_budgets`

**Kolom**

-   `id_finance_budget` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `period_month` --- `varchar(7) NOT NULL`
-   `category_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `category_name` --- `varchar(150) NOT NULL`
-   `amount` --- `decimal(15,2) NOT NULL`
-   `warning_threshold_percent` ---
    `decimal(5,2) NOT NULL DEFAULT 80.00`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'active'`
-   `notes` --- `text DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `updated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `updated_by_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_budget`

**Unique key** - `finance_budgets_period_category_unique`:
`` period_month`,`category_id ``

**Index** - `finance_budgets_period_month_status_index`:
`` period_month`,`status ``

**Engine:** `InnoDB`.

### `finance_budget_revisions`

**Kolom**

-   `id_finance_budget_revision` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_budget_id` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(30) NOT NULL`
-   `before_amount` --- `decimal(15,2) DEFAULT NULL`
-   `after_amount` --- `decimal(15,2) DEFAULT NULL`
-   `before_warning_threshold_percent` --- `decimal(5,2) DEFAULT NULL`
-   `after_warning_threshold_percent` --- `decimal(5,2) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `before_snapshot` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_snapshot`))`
-   `after_snapshot` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_snapshot`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_budget_revision`

**Index** - `finance_budget_revisions_budget_occurred_idx`:
`` finance_budget_id`,`occurred_at ``

**Foreign key** - `finance_budget_revisions_budget_fk`:
`finance_budget_id` → `finance_budgets`.`id_finance_budget`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `finance_targets`

**Kolom**

-   `id_finance_target` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `period_month` --- `varchar(7) NOT NULL`
-   `target_pendapatan_jasa` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `target_pendapatan_bersih` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `target_laba_bersih` --- `decimal(15,2) NOT NULL DEFAULT 0.00`
-   `status` --- `varchar(30) NOT NULL DEFAULT 'active'`
-   `notes` --- `text DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `updated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `updated_by_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_target`

**Unique key** - `finance_targets_period_month_unique`: `period_month`

**Engine:** `InnoDB`.

### `finance_target_revisions`

**Kolom**

-   `id_finance_target_revision` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_target_id` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(30) NOT NULL`
-   `before_snapshot` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_snapshot`))`
-   `after_snapshot` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_snapshot`))`
-   `reason` --- `text DEFAULT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_target_revision`

**Index** - `finance_target_revisions_target_occurred_idx`:
`` finance_target_id`,`occurred_at ``

**Foreign key** - `finance_target_revisions_target_fk`:
`finance_target_id` → `finance_targets`.`id_finance_target`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

## 3. Finance BI, alert & snapshot

### `finance_alert_rules`

**Kolom**

-   `id_finance_alert_rule` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `rule_key` --- `varchar(80) NOT NULL`
-   `category` --- `varchar(50) NOT NULL`
-   `default_priority` --- `varchar(20) NOT NULL DEFAULT 'medium'`
-   `is_enabled` --- `tinyint(1) NOT NULL DEFAULT 1`
-   `config` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`))`
-   `description` --- `text DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `updated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `updated_by_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_alert_rule`

**Unique key** - `finance_alert_rules_rule_key_unique`: `rule_key`

**Engine:** `InnoDB`.

### `finance_alerts`

**Kolom**

-   `id_finance_alert` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `rule_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `rule_key` --- `varchar(80) NOT NULL`
-   `category` --- `varchar(50) NOT NULL`
-   `priority` --- `varchar(20) NOT NULL DEFAULT 'medium'`
-   `condition_status` --- `varchar(30) NOT NULL DEFAULT 'active'`
-   `condition_state` --- `varchar(80) NOT NULL`
-   `condition_signature` --- `varchar(191) DEFAULT NULL`
-   `episode_group_key` --- `varchar(191) NOT NULL`
-   `previous_alert_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `root_alert_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `active_dedup_key` --- `varchar(191) DEFAULT NULL`
-   `entity_type` --- `varchar(80) DEFAULT NULL`
-   `entity_id` --- `varchar(80) DEFAULT NULL`
-   `period_key` --- `varchar(80) DEFAULT NULL`
-   `title` --- `varchar(255) NOT NULL`
-   `message` --- `text DEFAULT NULL`
-   `action_owner_role` --- `varchar(50) DEFAULT NULL`
-   `action_owner_user_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `action_scope` --- `varchar(80) DEFAULT NULL`
-   `source_url` --- `varchar(500) DEFAULT NULL`
-   `current_values` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`current_values`))`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `detected_at` --- `timestamp NULL DEFAULT NULL`
-   `last_observed_at` --- `timestamp NULL DEFAULT NULL`
-   `resolved_at` --- `timestamp NULL DEFAULT NULL`
-   `acknowledged_at` --- `timestamp NULL DEFAULT NULL`
-   `dismissed_at` --- `timestamp NULL DEFAULT NULL`
-   `created_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `created_by_name` --- `varchar(150) DEFAULT NULL`
-   `updated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `updated_by_name` --- `varchar(150) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_alert`

**Unique key** - `finance_alerts_active_dedup_unique`:
`active_dedup_key`

**Index** - `finance_alerts_rule_fk`: `rule_id` -
`finance_alerts_prev_fk`: `previous_alert_id` -
`finance_alerts_root_fk`: `root_alert_id` -
`finance_alerts_status_priority_detected_idx`:
`` condition_status`,`priority`,`detected_at `` -
`finance_alerts_group_detected_idx`:
`` episode_group_key`,`detected_at `` -
`finance_alerts_rule_entity_idx`:
`` rule_key`,`entity_type`,`entity_id `` -
`finance_alerts_category_status_idx`: `` category`,`condition_status ``

**Foreign key** - `finance_alerts_prev_fk`: `previous_alert_id` →
`finance_alerts`.`id_finance_alert` (`ON DELETE SET`) -
`finance_alerts_root_fk`: `root_alert_id` →
`finance_alerts`.`id_finance_alert` (`ON DELETE SET`) -
`finance_alerts_rule_fk`: `rule_id` →
`finance_alert_rules`.`id_finance_alert_rule` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `finance_alert_events`

**Kolom**

-   `id_finance_alert_event` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_alert_id` --- `bigint(20) unsigned NOT NULL`
-   `action` --- `varchar(50) NOT NULL`
-   `from_status` --- `varchar(30) DEFAULT NULL`
-   `to_status` --- `varchar(30) DEFAULT NULL`
-   `from_condition_state` --- `varchar(80) DEFAULT NULL`
-   `to_condition_state` --- `varchar(80) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_alert_event`

**Index** - `finance_alert_events_alert_occurred_idx`:
`` finance_alert_id`,`occurred_at ``

**Foreign key** - `finance_alert_events_alert_fk`: `finance_alert_id` →
`finance_alerts`.`id_finance_alert` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `finance_alert_reads`

**Kolom**

-   `id_finance_alert_read` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `finance_alert_id` --- `bigint(20) unsigned NOT NULL`
-   `user_id` --- `bigint(20) unsigned NOT NULL`
-   `read_at` --- `timestamp NOT NULL`
-   `read_channel` --- `varchar(30) NOT NULL DEFAULT 'in_app'`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_alert_read`

**Unique key** - `finance_alert_reads_alert_user_unique`:
`` finance_alert_id`,`user_id ``

**Index** - `finance_alert_reads_user_read_idx`: `` user_id`,`read_at ``

**Foreign key** - `finance_alert_reads_alert_fk`: `finance_alert_id` →
`finance_alerts`.`id_finance_alert` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `finance_summary_windows`

**Kolom**

-   `id_finance_summary_window` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `logical_window_identity` --- `varchar(191) NOT NULL`
-   `summary_type` --- `varchar(30) NOT NULL`
-   `period_start` --- `date NOT NULL`
-   `period_end` --- `date NOT NULL`
-   `timezone` --- `varchar(64) NOT NULL DEFAULT 'Asia/Jakarta'`
-   `schema_version` --- `varchar(40) NOT NULL`
-   `source_version` --- `varchar(40) NOT NULL`
-   `current_snapshot_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `current_snapshot_version` --- `int(10) unsigned DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_summary_window`

**Unique key** - `finance_summary_windows_identity_unique`:
`logical_window_identity`

**Index** - `finance_summary_windows_period_idx`:
`` summary_type`,`period_start`,`period_end `` -
`finance_summary_windows_current_snapshot_fk`: `current_snapshot_id`

**Foreign key** - `finance_summary_windows_current_snapshot_fk`:
`current_snapshot_id` →
`finance_summary_snapshots`.`id_finance_summary_snapshot`
(`ON DELETE SET`)

**Engine:** `InnoDB`.

### `finance_summary_runs`

**Kolom**

-   `id_finance_summary_run` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `window_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `logical_window_identity` --- `varchar(191) NOT NULL`
-   `summary_type` --- `varchar(30) NOT NULL`
-   `period_start` --- `date NOT NULL`
-   `period_end` --- `date NOT NULL`
-   `timezone` --- `varchar(64) NOT NULL DEFAULT 'Asia/Jakarta'`
-   `schema_version` --- `varchar(40) NOT NULL`
-   `source_version` --- `varchar(40) NOT NULL`
-   `trigger_type` --- `varchar(30) NOT NULL`
-   `status` --- `varchar(40) NOT NULL DEFAULT 'queued'`
-   `snapshot_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `requested_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `requested_by_name` --- `varchar(150) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `metadata` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`))`
-   `error_message` --- `text DEFAULT NULL`
-   `started_at` --- `timestamp NULL DEFAULT NULL`
-   `finished_at` --- `timestamp NULL DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_summary_run`

**Index** - `finance_summary_runs_window_fk`: `window_id` -
`finance_summary_runs_status_created_idx`: `` status`,`created_at `` -
`finance_summary_runs_identity_created_idx`:
`` logical_window_identity`,`created_at `` -
`finance_summary_runs_snapshot_fk`: `snapshot_id`

**Foreign key** - `finance_summary_runs_snapshot_fk`: `snapshot_id` →
`finance_summary_snapshots`.`id_finance_summary_snapshot`
(`ON DELETE SET`) - `finance_summary_runs_window_fk`: `window_id` →
`finance_summary_windows`.`id_finance_summary_window` (`ON DELETE SET`)

**Engine:** `InnoDB`.

### `finance_summary_snapshots`

**Kolom**

-   `id_finance_summary_snapshot` ---
    `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `run_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `window_id` --- `bigint(20) unsigned NOT NULL`
-   `logical_window_identity` --- `varchar(191) NOT NULL`
-   `summary_type` --- `varchar(30) NOT NULL`
-   `period_start` --- `date NOT NULL`
-   `period_end` --- `date NOT NULL`
-   `timezone` --- `varchar(64) NOT NULL DEFAULT 'Asia/Jakarta'`
-   `schema_version` --- `varchar(40) NOT NULL`
-   `source_version` --- `varchar(40) NOT NULL`
-   `snapshot_version` --- `int(10) unsigned NOT NULL`
-   `is_current` --- `tinyint(1) NOT NULL DEFAULT 0`
-   `supersedes_snapshot_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `trigger_type` --- `varchar(30) NOT NULL`
-   `status` --- `varchar(40) NOT NULL DEFAULT 'completed'`
-   `payload` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`))`
-   `checksum` --- `varchar(128) NOT NULL`
-   `source_refs` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`source_refs`))`
-   `data_quality` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_quality`))`
-   `generated_by` --- `bigint(20) unsigned DEFAULT NULL`
-   `generated_by_name` --- `varchar(150) DEFAULT NULL`
-   `generated_at` --- `timestamp NULL DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_finance_summary_snapshot`

**Unique key** - `finance_summary_snapshots_identity_version_unique`:
`` logical_window_identity`,`snapshot_version ``

**Index** - `finance_summary_snapshots_run_fk`: `run_id` -
`finance_summary_snapshots_window_fk`: `window_id` -
`finance_summary_snapshots_period_idx`:
`` summary_type`,`period_start`,`period_end `` -
`finance_summary_snapshots_supersedes_idx`: `supersedes_snapshot_id`

**Foreign key** - `finance_summary_snapshots_run_fk`: `run_id` →
`finance_summary_runs`.`id_finance_summary_run` (`ON DELETE SET`) -
`finance_summary_snapshots_supersedes_fk`: `supersedes_snapshot_id` →
`finance_summary_snapshots`.`id_finance_summary_snapshot`
(`ON DELETE SET`) - `finance_summary_snapshots_window_fk`: `window_id` →
`finance_summary_windows`.`id_finance_summary_window`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

## 3. Identitas & otorisasi

### `users`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `name` --- `varchar(255) NOT NULL`
-   `email` --- `varchar(255) NOT NULL`
-   `email_verified_at` --- `timestamp NULL DEFAULT NULL`
-   `no_hp` --- `varchar(20) DEFAULT NULL`
-   `password` --- `varchar(255) NOT NULL`
-   `status` --- `varchar(20) NOT NULL DEFAULT 'active'`
-   `remember_token` --- `varchar(100) DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`
-   `deleted_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id`

**Unique key** - `users_email_unique`: `email`

**Engine:** `InnoDB`.

### `roles`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `name` --- `varchar(255) NOT NULL`
-   `guard_name` --- `varchar(255) NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id`

**Unique key** - `roles_name_guard_name_unique`: `` name`,`guard_name ``

**Engine:** `InnoDB`.

### `permissions`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `name` --- `varchar(255) NOT NULL`
-   `guard_name` --- `varchar(255) NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id`

**Unique key** - `permissions_name_guard_name_unique`:
`` name`,`guard_name ``

**Engine:** `InnoDB`.

### `model_has_roles`

**Kolom**

-   `role_id` --- `bigint(20) unsigned NOT NULL`
-   `model_type` --- `varchar(255) NOT NULL`
-   `model_id` --- `bigint(20) unsigned NOT NULL`

**PK:** `` role_id`,`model_id`,`model_type ``

**Index** - `model_has_roles_model_id_model_type_index`:
`` model_id`,`model_type ``

**Foreign key** - `model_has_roles_role_id_foreign`: `role_id` →
`roles`.`id` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `model_has_permissions`

**Kolom**

-   `permission_id` --- `bigint(20) unsigned NOT NULL`
-   `model_type` --- `varchar(255) NOT NULL`
-   `model_id` --- `bigint(20) unsigned NOT NULL`

**PK:** `` permission_id`,`model_id`,`model_type ``

**Index** - `model_has_permissions_model_id_model_type_index`:
`` model_id`,`model_type ``

**Foreign key** - `model_has_permissions_permission_id_foreign`:
`permission_id` → `permissions`.`id` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `role_has_permissions`

**Kolom**

-   `permission_id` --- `bigint(20) unsigned NOT NULL`
-   `role_id` --- `bigint(20) unsigned NOT NULL`

**PK:** `` permission_id`,`role_id ``

**Index** - `role_has_permissions_role_id_foreign`: `role_id`

**Foreign key** - `role_has_permissions_permission_id_foreign`:
`permission_id` → `permissions`.`id` (`ON DELETE CASCADE`) -
`role_has_permissions_role_id_foreign`: `role_id` → `roles`.`id`
(`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

### `user_permission_overrides`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `user_id` --- `bigint(20) unsigned NOT NULL`
-   `permission_name` --- `varchar(100) NOT NULL`
-   `status` ---
    `enum('INHERIT','GRANT','DENY') NOT NULL DEFAULT 'INHERIT'`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id`

**Unique key** -
`user_permission_overrides_user_id_permission_name_unique`:
`` user_id`,`permission_name ``

**Foreign key** - `user_permission_overrides_user_id_foreign`: `user_id`
→ `users`.`id` (`ON DELETE CASCADE`)

**Engine:** `InnoDB`.

## 3. Konfigurasi, audit & framework

### `app_settings`

**Kolom**

-   `id_setting` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `nama_app` --- `varchar(150) NOT NULL`
-   `versi_app` --- `varchar(50) NOT NULL`
-   `logo_path` --- `varchar(500) DEFAULT NULL`
-   `nomor_laundry` --- `varchar(30) NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_setting`

**Engine:** `InnoDB`.

### `bi_audit_trails`

**Kolom**

-   `id_audit` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `entity_type` --- `varchar(80) NOT NULL`
-   `entity_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `action` --- `varchar(80) NOT NULL`
-   `actor_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `actor_name` --- `varchar(150) DEFAULT NULL`
-   `reason` --- `text DEFAULT NULL`
-   `before` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before`))`
-   `after` ---
    `longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after`))`
-   `occurred_at` --- `timestamp NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id_audit`

**Index** - `bi_audit_trails_entity_type_entity_id_index`:
`` entity_type`,`entity_id `` - `bi_audit_trails_occurred_at_index`:
`occurred_at`

**Engine:** `InnoDB`.

### `cache`

**Kolom**

-   `key` --- `varchar(255) NOT NULL`
-   `value` --- `mediumtext NOT NULL`
-   `expiration` --- `bigint(20) NOT NULL`

**PK:** `key`

**Index** - `cache_expiration_index`: `expiration`

**Engine:** `InnoDB`.

### `cache_locks`

**Kolom**

-   `key` --- `varchar(255) NOT NULL`
-   `owner` --- `varchar(255) NOT NULL`
-   `expiration` --- `bigint(20) NOT NULL`

**PK:** `key`

**Index** - `cache_locks_expiration_index`: `expiration`

**Engine:** `InnoDB`.

### `failed_jobs`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `uuid` --- `varchar(255) NOT NULL`
-   `connection` --- `varchar(255) NOT NULL`
-   `queue` --- `varchar(255) NOT NULL`
-   `payload` --- `longtext NOT NULL`
-   `exception` --- `longtext NOT NULL`
-   `failed_at` --- `timestamp NOT NULL DEFAULT current_timestamp()`

**PK:** `id`

**Unique key** - `failed_jobs_uuid_unique`: `uuid`

**Index** - `failed_jobs_connection_queue_failed_at_index`:
`` connection`,`queue`,`failed_at ``

**Engine:** `InnoDB`.

### `job_batches`

**Kolom**

-   `id` --- `varchar(255) NOT NULL`
-   `name` --- `varchar(255) NOT NULL`
-   `total_jobs` --- `int(11) NOT NULL`
-   `pending_jobs` --- `int(11) NOT NULL`
-   `failed_jobs` --- `int(11) NOT NULL`
-   `failed_job_ids` --- `longtext NOT NULL`
-   `options` --- `mediumtext DEFAULT NULL`
-   `cancelled_at` --- `int(11) DEFAULT NULL`
-   `created_at` --- `int(11) NOT NULL`
-   `finished_at` --- `int(11) DEFAULT NULL`

**PK:** `id`

**Engine:** `InnoDB`.

### `jobs`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `queue` --- `varchar(255) NOT NULL`
-   `payload` --- `longtext NOT NULL`
-   `attempts` --- `smallint(5) unsigned NOT NULL`
-   `reserved_at` --- `int(10) unsigned DEFAULT NULL`
-   `available_at` --- `int(10) unsigned NOT NULL`
-   `created_at` --- `int(10) unsigned NOT NULL`

**PK:** `id`

**Index** - `jobs_queue_index`: `queue`

**Engine:** `InnoDB`.

### `migrations`

**Kolom**

-   `id` --- `int(10) unsigned NOT NULL AUTO_INCREMENT`
-   `migration` --- `varchar(255) NOT NULL`
-   `batch` --- `int(11) NOT NULL`

**PK:** `id`

**Engine:** `InnoDB`.

### `password_reset_tokens`

**Kolom**

-   `email` --- `varchar(255) NOT NULL`
-   `token` --- `varchar(255) NOT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `email`

**Engine:** `InnoDB`.

### `personal_access_tokens`

**Kolom**

-   `id` --- `bigint(20) unsigned NOT NULL AUTO_INCREMENT`
-   `tokenable_type` --- `varchar(255) NOT NULL`
-   `tokenable_id` --- `bigint(20) unsigned NOT NULL`
-   `name` --- `text NOT NULL`
-   `token` --- `varchar(64) NOT NULL`
-   `abilities` --- `text DEFAULT NULL`
-   `last_used_at` --- `timestamp NULL DEFAULT NULL`
-   `expires_at` --- `timestamp NULL DEFAULT NULL`
-   `created_at` --- `timestamp NULL DEFAULT NULL`
-   `updated_at` --- `timestamp NULL DEFAULT NULL`

**PK:** `id`

**Unique key** - `personal_access_tokens_token_unique`: `token`

**Index** - `personal_access_tokens_tokenable_type_tokenable_id_index`:
`` tokenable_type`,`tokenable_id `` -
`personal_access_tokens_expires_at_index`: `expires_at`

**Engine:** `InnoDB`.

### `sessions`

**Kolom**

-   `id` --- `varchar(255) NOT NULL`
-   `user_id` --- `bigint(20) unsigned DEFAULT NULL`
-   `ip_address` --- `varchar(45) DEFAULT NULL`
-   `user_agent` --- `text DEFAULT NULL`
-   `payload` --- `longtext NOT NULL`
-   `last_activity` --- `int(11) NOT NULL`

**PK:** `id`

**Index** - `sessions_user_id_index`: `user_id` -
`sessions_last_activity_index`: `last_activity`

**Engine:** `InnoDB`.

## 4. Catatan Struktur

-   Kolom seperti `actor_id`, `created_by`, `updated_by`, `verified_by`,
    dan `void_by` tidak otomatis merupakan foreign key jika constraint
    tidak didefinisikan pada dump.
-   Tabel polymorphic Laravel/Spatie seperti `model_has_roles`,
    `model_has_permissions`, dan `personal_access_tokens` menggunakan
    pasangan tipe/model ID; relasinya tidak selalu berupa foreign key
    langsung ke `users`.
-   Beberapa kolom JSON disimpan sebagai `LONGTEXT` dengan
    `CHECK (json_valid(...))`; deklarasi aktual mengikuti dump.
-   Pengelompokan domain merupakan klasifikasi dokumentasi berdasarkan
    nama dan struktur tabel, bukan schema fisik terpisah.

## 5. Validasi terhadap Migration

SQL dump adalah snapshot struktur. Sebelum dokumen dinyatakan final,
bandingkan tabel, kolom, index, unique key, dan FK dengan seluruh
migration pada `backend/database/migrations/`, termasuk migration RBAC
`2026_12_10_000001_consolidate_rbac_baseline.php`. Migration
rekonsiliasi RBAC dapat mengubah data permission tanpa mengubah struktur
tabel.

Jangan menganggap SQL dump sebagai pengganti migration. Migration tetap
menjadi mekanisme resmi pembentukan dan evolusi schema pada instalasi
aplikasi.
