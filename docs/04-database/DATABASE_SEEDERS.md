# Database Seeders — Laundry Management Systemment Systemment System

| Informasi     | Keterangan       |
| ------------- | ---------------- |
| Nama Proyek   | Laundry Management Systemment Systemment System   |
| Dokumen       | Database Seeders |
| Versi Dokumen | 1.0              |
| Tanggal       | 10 Desember 2026 |
| Framework     | Laravel          |
| DBMS          | MariaDB          |

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan mekanisme pengisian data awal database Laundry Management System menggunakan Laravel Database Seeders.

Seeder digunakan untuk menyiapkan data yang diperlukan aplikasi agar dapat digunakan setelah instalasi database.

### 1.2 Ruang Lingkup

Dokumentasi ini mencakup:

- Struktur dan lokasi seeder.
- Initial setup data.
- Pembuatan akun Owner pertama.
- Data demo dan testing.
- Idempotency.
- Konfigurasi seeder.
- Perintah eksekusi.
- Keamanan dan pemisahan lingkungan.

---

## 2. Lokasi Seeder

File seeder berada di:

```text
backend/
└── database/
    └── seeders/
        ├── DatabaseSeeder.php
        ├── AdminUserSeeder.php
        ├── RolePermissionSeeder.php
        ├── AppSettingSeeder.php
        ├── MetodePembayaranSeeder.php
        ├── WaktuLayananSeeder.php
        ├── LayananSeeder.php
        └── OwnerSetupSeeder.php
```

Daftar tersebut merupakan komponen seeder yang telah dibahas dalam audit. Daftar final tetap perlu dicocokkan dengan seluruh file pada repository.

---

## 3. Kategori Seeder

Seeder Laundry Management System dibagi berdasarkan tujuan penggunaannya.

### 3.1 Initial Setup Seeder

Initial setup digunakan untuk menyiapkan data dasar yang dibutuhkan aplikasi.

Data tersebut meliputi:

- Role dan permission.
- Pengaturan aplikasi.
- Metode pembayaran bawaan.
- Waktu layanan.
- Layanan laundry.
- Akun Owner pertama melalui mekanisme setup tersendiri.

Data awal harus disiapkan tanpa menghapus konfigurasi yang sudah disesuaikan oleh pengguna.

### 3.2 Demo Seeder

Seeder demo digunakan untuk menyediakan akun dan data contoh bagi kebutuhan demonstrasi.

Data demo tidak boleh otomatis dibuat pada instalasi production.

`AdminUserSeeder` telah diatur agar tidak menjadi bagian dari pipeline `DatabaseSeeder` production.

### 3.3 Testing Seeder

Seeder testing digunakan untuk menyiapkan data yang dibutuhkan pengujian otomatis.

Data testing harus digunakan pada lingkungan testing yang terpisah dari database operasional.

---

## 4. DatabaseSeeder

File utama:

```text
backend/database/seeders/DatabaseSeeder.php
```

`DatabaseSeeder` menjadi entry point untuk menjalankan seeder utama melalui perintah:

```bash
php artisan db:seed
```

Berdasarkan hasil audit, `DatabaseSeeder` tidak lagi menjalankan `AdminUserSeeder` secara otomatis.

Dengan demikian, instalasi production tidak otomatis memperoleh akun demo atau akun administrator bawaan.

---

## 5. Daftar Seeder dan Tanggung Jawab

### 5.1 RolePermissionSeeder

Digunakan untuk menyiapkan role dan permission aplikasi.

Role utama:

- Owner
- Admin
- Karyawan
- Kurir

Seeder ini menggunakan pendekatan additive, yaitu membuat data yang belum tersedia dan memberikan permission sesuai baseline yang telah ditentukan.

Seeder tidak dimaksudkan untuk menghapus seluruh role atau permission yang sudah ada.

### 5.2 AppSettingSeeder

Digunakan untuk membuat konfigurasi awal aplikasi.

Seeder hanya membuat data apabila belum tersedia.

Nilai konfigurasi yang telah diubah pengguna harus dipertahankan, termasuk:

- `nama_app`
- `versi_app`
- `logo_path`
- `nomor_laundry`

### 5.3 MetodePembayaranSeeder

Digunakan untuk menyiapkan metode pembayaran bawaan.

Seeder hanya menambahkan metode yang belum tersedia.

Perubahan nama, deskripsi, dan status aktif yang telah dilakukan pengguna tidak boleh ditimpa saat seeder dijalankan ulang.

### 5.4 WaktuLayananSeeder

Digunakan untuk menyiapkan pilihan waktu pengerjaan laundry.

Seeder hanya menambahkan data yang belum tersedia.

Nilai estimasi, deskripsi, dan status aktif yang telah disesuaikan pengguna harus dipertahankan.

### 5.5 LayananSeeder

Digunakan untuk menyiapkan layanan laundry bawaan.

Identitas layanan ditentukan berdasarkan kombinasi atribut yang digunakan dalam implementasi seeder.

Seeder tidak boleh menimpa harga, deskripsi, atau status aktif layanan yang sudah disesuaikan pengguna.

Aturan layanan khusus yang harus dipertahankan:

- Express 4 Jam hanya berlaku untuk layanan kiloan.
- Cuci Setrika Express 4 Jam memiliki harga awal Rp15.000/kg.

### 5.6 OwnerSetupSeeder

Digunakan untuk membuat akun Owner pertama ketika aplikasi baru dipasang.

Mekanisme setup:

1. Meminta nama Owner.
2. Meminta alamat email.
3. Meminta password secara interaktif.
4. Memastikan password memenuhi ketentuan minimum 12 karakter dan tidak mengandung spasi.
5. Menolak proses apabila Owner sudah tersedia.
6. Menolak email yang sudah digunakan.
7. Menolak eksekusi non-interaktif.

Password dimasukkan melalui prompt rahasia dan diproses menggunakan mekanisme hashing Laravel.

Seeder ini tidak membuat akun Owner dengan password bawaan yang sudah ditentukan.

### 5.7 AdminUserSeeder

Digunakan untuk kebutuhan akun demo pada lingkungan yang diizinkan.

Seeder ini memiliki pembatasan lingkungan dan konfigurasi agar akun demo tidak otomatis dibuat pada production.

Akun demo bukan bagian dari proses pembuatan akun Owner pertama.

---

## 6. Idempotency

Seeder dirancang agar dapat dijalankan lebih dari satu kali tanpa menghasilkan duplikasi data atau menimpa konfigurasi pengguna.

Prinsip yang digunakan:

- Menggunakan pemeriksaan keberadaan data.
- Menggunakan pendekatan `firstOrCreate` atau mekanisme setara sesuai kebutuhan.
- Tidak menghapus seluruh data tabel.
- Tidak menimpa konfigurasi yang telah diubah pengguna.
- Tidak mengaktifkan kembali metode atau layanan yang sebelumnya dinonaktifkan tanpa aturan eksplisit.

Pengujian idempotency telah menjadi bagian dari `SeederIdempotencyAndRbacAuditTest.php`.

---

## 7. Konfigurasi Demo Accounts

Konfigurasi seeder demo berada pada:

```text
backend/config/seeders.php
```

Konfigurasi `demo_accounts` secara default bernilai `false`.

Artinya, akun demo tidak otomatis diaktifkan pada instalasi normal.

Ketentuan pengaktifan demo harus mengikuti pemeriksaan lingkungan dan pengamanan yang diterapkan oleh `AdminUserSeeder`.

Jangan mengaktifkan konfigurasi demo pada production hanya untuk mempermudah login.

---

## 8. Perintah Seeder

Seluruh perintah dijalankan dari direktori `backend/`.

### 8.1 Menjalankan Seeder Utama

```bash
php artisan db:seed
```

Menjalankan `DatabaseSeeder` sesuai konfigurasi aplikasi.

### 8.2 Menjalankan Seeder Tertentu

```bash
php artisan db:seed --class=RolePermissionSeeder
```

Contoh tersebut menjalankan seeder role dan permission secara langsung.

### 8.3 Menjalankan Seeder Demo

```bash
php artisan db:seed --class=AdminUserSeeder
```

Penggunaan seeder demo hanya diperbolehkan pada lingkungan yang telah diizinkan dan memenuhi pemeriksaan konfigurasi.

### 8.4 Setup Owner Pertama

```bash
php artisan db:seed --class=OwnerSetupSeeder
```

Perintah tersebut menjalankan proses interaktif pembuatan akun Owner pertama.

Pastikan dijalankan melalui terminal interaktif.

---

## 9. Prosedur Instalasi Awal

Prosedur umum instalasi database baru:

1. Membuat database MariaDB.
2. Mengatur koneksi database pada `.env`.
3. Memastikan database tujuan sudah benar.
4. Menjalankan migration.
5. Menjalankan `DatabaseSeeder`.
6. Membuat akun Owner pertama melalui `OwnerSetupSeeder`.
7. Login menggunakan akun Owner.
8. Memeriksa konfigurasi awal aplikasi.
9. Memastikan role dan permission telah tersedia.

Contoh:

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=OwnerSetupSeeder
```

Perintah tersebut merupakan urutan konseptual. Sebelum digunakan pada instalasi sebenarnya, pastikan mekanisme setup Owner dan kondisi akun pada database sesuai dengan implementasi terbaru.

---

## 10. Pemisahan Demo, Testing, dan Production

| Lingkungan  | Penggunaan Seeder                             |
| ----------- | --------------------------------------------- |
| Development | Initial setup dan data demo sesuai kebutuhan. |
| Testing     | Data khusus pengujian otomatis.               |
| Production  | Initial setup dan pembuatan Owner pertama.    |

Data demo tidak boleh masuk ke production secara otomatis.

Database testing harus terpisah dari database operasional.

Jangan menjalankan seeder yang mengubah atau menghapus data operasional tanpa pemeriksaan dan persetujuan.

---

## 11. Keamanan Seeder

Ketentuan keamanan:

1. Tidak menggunakan password bawaan yang sama untuk seluruh instalasi.
2. Password harus disimpan dalam bentuk hash.
3. Akun demo tidak dibuat otomatis pada production.
4. Seeder tidak boleh menghapus data operasional.
5. Seeder harus mempertahankan konfigurasi pengguna.
6. Seeder RBAC harus sesuai kebijakan role dan permission yang disetujui.
7. Seeder testing hanya boleh dijalankan pada database testing.
8. Sebelum eksekusi, pastikan target database sudah benar.

---

## 12. Pengujian Seeder

Pengujian dilakukan melalui:

```text
backend/tests/Feature/SeederIdempotencyAndRbacAuditTest.php
```

Berdasarkan hasil audit terakhir, pengujian mencakup:

- Instalasi baru tanpa akun demo otomatis.
- Perilaku `migrate --seed`.
- Idempotency `DatabaseSeeder`.
- Pelestarian konfigurasi aplikasi.
- Pelestarian konfigurasi metode pembayaran.
- Pelestarian konfigurasi waktu layanan.
- Pelestarian konfigurasi layanan.
- Kesesuaian role dan permission.
- Rekonsiliasi migration terhadap permission lama.
- Idempotency migration.
- Penolakan pembuatan Owner ketika email telah digunakan.

Hasil audit terakhir yang dilaporkan:

- 141 pengujian PHPUnit berhasil.
- 1.261 assertions berhasil.

Hasil tersebut merupakan hasil pengujian pada saat audit dan perlu diperbarui apabila implementasi berubah.

---

## 13. Dokumentasi Terkait

- `DATABASE_DESIGN.md`
- `DATABASE_SCHEMA.md`
- `DATABASE_RELATIONSHIP.md`
- `DATABASE_MIGRATIONS.md`
- `INSTALLATION_OWNER_SETUP.md`
