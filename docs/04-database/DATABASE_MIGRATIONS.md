# Database Migrations — Laundry Management Systemment System

| Informasi     | Keterangan          |
| ------------- | ------------------- |
| Nama Proyek   | Laundry Management System      |
| Dokumen       | Database Migrations |
| Versi Dokumen | 1.0                 |
| Tanggal       | 10 Desember 2026    |
| Framework     | Laravel             |
| DBMS          | MariaDB             |

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan mekanisme pengelolaan perubahan struktur database Laundry Management System menggunakan Laravel Database Migrations.

Dokumen menjadi acuan bagi developer atau administrator ketika melakukan instalasi database baru, menerapkan perubahan struktur, dan memeriksa riwayat migration.

### 1.2 Ruang Lingkup

Dokumentasi ini mencakup:

- Lokasi dan struktur file migration.
- Mekanisme eksekusi migration.
- Pembuatan migration baru.
- Pemeriksaan status migration.
- Penerapan migration pada lingkungan berbeda.
- Strategi keamanan dan rollback.
- Ketentuan perubahan struktur database.

---

## 2. Lokasi Migration

File migration berada di:

```text
backend/
└── database/
    └── migrations/
        ├── xxxx_xx_xx_xxxxxx_create_...
        ├── xxxx_xx_xx_xxxxxx_add_...
        └── ...
```

Laravel membaca file migration berdasarkan timestamp pada nama file.

Timestamp menentukan urutan eksekusi migration.

---

## 3. Fungsi Migration

Migration digunakan untuk mengelola perubahan struktur database secara terkontrol.

Penggunaannya meliputi:

1. Membuat tabel baru.
2. Menambahkan kolom.
3. Mengubah struktur kolom.
4. Menghapus kolom atau tabel apabila memang diperlukan.
5. Menambahkan primary key dan foreign key.
6. Menambahkan unique constraint.
7. Membuat atau menghapus index.
8. Menyesuaikan struktur database terhadap kebutuhan fitur.

Migration bukan mekanisme untuk memasukkan data demo atau menggantikan fungsi seeder.

---

## 4. Siklus Migration

Siklus pengelolaan migration terdiri dari:

1. Developer mengidentifikasi perubahan struktur yang diperlukan.
2. Developer membuat file migration baru.
3. Perubahan ditulis menggunakan Laravel Schema Builder atau SQL yang sesuai.
4. Migration diuji pada database development atau testing.
5. Hasil perubahan diperiksa.
6. Migration diterapkan pada lingkungan tujuan setelah mendapat persetujuan.

Migration harus menjadi bagian dari repository agar perubahan struktur database dapat ditelusuri melalui Git.

---

## 5. Perintah Migration

Seluruh perintah dijalankan dari direktori `backend/`.

### 5.1 Memeriksa Status Migration

```bash
php artisan migrate:status
```

Perintah tersebut menampilkan migration yang sudah dan belum diterapkan.

### 5.2 Menjalankan Migration

```bash
php artisan migrate
```

Perintah tersebut menerapkan migration yang belum dijalankan pada database yang dikonfigurasi.

### 5.3 Membuat Migration Baru

```bash
php artisan make:migration create_example_table
```

Contoh penamaan migration:

```text
create_example_table
add_status_to_example_table
add_index_to_example_table
```

### 5.4 Menjalankan Migration pada Testing

```bash
php artisan migrate --env=testing
```

Pastikan konfigurasi lingkungan testing menunjuk ke database testing yang benar sebelum menjalankan perintah.

### 5.5 Rollback

```bash
php artisan migrate:rollback
```

Perintah rollback membatalkan batch migration terakhir sesuai implementasi method `down()` masing-masing migration.

**Peringatan:** rollback dapat mengubah atau menghilangkan struktur dan data. Jangan menjalankannya pada database operasional tanpa pemeriksaan dampak dan persetujuan.

---

## 6. Ketentuan Pembuatan Migration

Setiap migration baru harus memenuhi ketentuan berikut:

- Memiliki nama yang menjelaskan perubahan.
- Menggunakan timestamp sesuai mekanisme Laravel.
- Memiliki implementasi `up()` yang jelas.
- Memiliki implementasi `down()` yang sesuai apabila rollback memang aman dan memungkinkan.
- Mempertimbangkan foreign key dan index.
- Memperhatikan data yang sudah tersimpan.
- Diuji pada database development atau testing.
- Tidak mengubah data operasional tanpa kebutuhan dan persetujuan yang jelas.

### 6.1 Migration Forward-Only

Pada kondisi tertentu, migration dapat dirancang sebagai forward-only.

Artinya, perubahan tidak dapat dipulihkan secara otomatis melalui `down()`.

Sebagai contoh, migration rekonsiliasi hak akses dapat mencabut permission lama yang tidak seharusnya diberikan.

Untuk perubahan semacam ini, rollback tidak boleh dianggap sebagai cara untuk mengembalikan seluruh kondisi sebelumnya. Pemulihan harus dilakukan melalui migration baru yang secara eksplisit mengatur kondisi yang diinginkan.

### 6.2 Migration yang Sudah Diterapkan

Migration yang sudah diterapkan pada lingkungan berjalan tidak boleh diedit sembarangan.

Apabila struktur perlu diubah, buat migration baru.

Tujuannya adalah mempertahankan riwayat perubahan dan mencegah perbedaan struktur antara instalasi lama dan instalasi baru.

---

## 7. Migration dan Keamanan Data

Sebelum menjalankan migration, developer wajib memastikan:

1. Database tujuan sudah benar.
2. File `.env` menggunakan konfigurasi yang sesuai.
3. Perubahan migration sudah diperiksa.
4. Risiko kehilangan atau perubahan data telah dianalisis.
5. Backup tersedia apabila perubahan berisiko terhadap data operasional.

Database operasional `laundry` tidak boleh digunakan untuk pengujian migration yang berpotensi destruktif.

Pengujian harus dilakukan pada database khusus testing atau development.

---

## 8. Migration RBAC

Salah satu migration tambahan hasil audit seeder dan hak akses adalah:

```text
2026_12_10_000001_consolidate_rbac_baseline.php
```

Migration tersebut digunakan untuk melakukan rekonsiliasi baseline role dan permission.

Karakteristik implementasinya berdasarkan hasil audit:

- Bersifat forward-only.
- Dirancang idempotent.
- Menyesuaikan pemberian permission terhadap kebijakan RBAC.
- Tidak mengubah `user_permission_overrides`.
- Tidak mengubah data operasional.
- Method `down()` tidak mengembalikan permission yang sebelumnya dicabut.

Migration ini harus diperiksa kembali terhadap repository sebelum dokumentasi dinyatakan final.

---

## 9. Instalasi Database Baru

Untuk instalasi baru, urutan umum yang digunakan adalah:

1. Membuat database MariaDB.
2. Mengatur koneksi database pada `.env`.
3. Memastikan konfigurasi koneksi benar.
4. Menjalankan migration.
5. Menjalankan seeder sesuai kebutuhan instalasi.
6. Membuat akun Owner pertama melalui mekanisme setup yang disediakan.

Contoh:

```bash
php artisan migrate
php artisan db:seed
```

Perintah dijalankan dari direktori `backend/`.

Detail seeder dan pembuatan akun Owner pertama dijelaskan pada `DATABASE_SEEDERS.md`.

---

## 10. Checklist Sebelum Migration

- [ ] Database tujuan sudah diverifikasi.
- [ ] Migration baru sudah diperiksa.
- [ ] Tidak ada perubahan tidak sengaja terhadap migration lama.
- [ ] Foreign key dan index sudah diperiksa.
- [ ] Risiko perubahan data sudah dianalisis.
- [ ] Pengujian berhasil pada database non-production.
- [ ] Backup tersedia jika diperlukan.
- [ ] Persetujuan penerapan pada production sudah diperoleh.

---

## 11. Dokumentasi Terkait

- `DATABASE_DESIGN.md`
- `DATABASE_SCHEMA.md`
- `DATABASE_RELATIONSHIP.md`
- `DATABASE_SEEDERS.md`

---
