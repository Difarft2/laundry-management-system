# Database Design — Laundry Management System

| Informasi     | Keterangan        |
| ------------- | ----------------- |
| Nama Proyek   | Laundry Management System    |
| Dokumen       | Database Design   |
| Versi Dokumen | 1.0               |
| Tanggal       | 10 Desember 2026  |
| Backend       | Laravel           |
| DBMS          | MariaDB           |
| Encoding      | UTF-8 (`utf8mb4`) |

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan rancangan umum database yang digunakan oleh aplikasi Laundry Management System. Dokumen menjadi acuan untuk memahami arsitektur penyimpanan data, prinsip desain, pengelolaan integritas data, serta hubungan database dengan backend aplikasi.

Dokumen ini juga menjadi dasar penyusunan dokumentasi teknis database yang lebih terperinci.

### 1.2 Ruang Lingkup

Database Laundry Management System digunakan untuk mendukung kebutuhan utama aplikasi, meliputi:

- Pengelolaan pengguna dan hak akses.
- Pengelolaan pelanggan.
- Pengelolaan layanan dan waktu pengerjaan laundry.
- Pengelolaan pesanan dan detail layanan.
- Pengelolaan pembayaran.
- Pengelolaan proses operasional laundry.
- Pengelolaan layanan antar-jemput dan kurir.
- Pengelolaan keuangan.
- Pengelolaan konfigurasi aplikasi.
- Pencatatan aktivitas dan audit sistem.

Cakupan tabel secara lengkap dijelaskan pada dokumen `DATABASE_SCHEMA.md`.

### 1.3 Referensi Implementasi

Rancangan database mengacu pada implementasi aktual dalam repository, terutama:

| Komponen               | Lokasi                         |
| ---------------------- | ------------------------------ |
| Database migrations    | `backend/database/migrations/` |
| Database seeders       | `backend/database/seeders/`    |
| Eloquent Models        | `backend/app/Models/`          |
| Database configuration | `backend/config/database.php`  |
| Seeder configuration   | `backend/config/seeders.php`   |
| Automated tests        | `backend/tests/`               |

---

## 2. Teknologi Database

### 2.1 Database Management System

Aplikasi menggunakan MariaDB sebagai sistem manajemen basis data relasional (RDBMS).

MariaDB digunakan untuk menyimpan dan mengelola data operasional serta data pendukung aplikasi.

### 2.2 Storage Engine

Tabel pada snapshot struktur database menggunakan InnoDB.

InnoDB mendukung kebutuhan aplikasi seperti:

- Transaksi database.
- Foreign key.
- Referential integrity.
- Row-level locking.
- Pemulihan data melalui mekanisme transaksi.

### 2.3 Character Set dan Collation

Database menggunakan konfigurasi:

- Character set: `utf8mb4`
- Collation: `utf8mb4_unicode_ci`

Konfigurasi tersebut mendukung penyimpanan teks Unicode, termasuk karakter khusus dan berbagai bahasa.

---

## 3. Arsitektur Database

Database merupakan bagian dari backend Laravel yang berada di direktori `backend/`.

Pengelolaan akses database dilakukan melalui lapisan backend, terutama menggunakan Eloquent ORM dan mekanisme query Laravel.

Secara konseptual, alur akses data adalah:

1. Pengguna berinteraksi dengan aplikasi melalui antarmuka.
2. Frontend mengirimkan permintaan kepada backend.
3. Backend memproses permintaan melalui route, middleware, controller, dan service yang relevan.
4. Backend mengakses database melalui Eloquent ORM atau query database.
5. Hasil pemrosesan dikembalikan kepada frontend.

Database tidak diakses langsung oleh frontend.

### 3.1 Pembagian Domain Data

Database dikelompokkan berdasarkan tanggung jawab fungsionalnya.

| Domain                       | Tanggung Jawab                                    |
| ---------------------------- | ------------------------------------------------- |
| Identity & Access Management | Pengguna, role, permission, dan pengaturan akses. |
| Customer Management          | Data pelanggan dan informasi pendukungnya.        |
| Laundry Services             | Jenis layanan, harga, dan waktu pengerjaan.       |
| Order Management             | Pesanan, detail pesanan, dan status pengerjaan.   |
| Payment Management           | Pembayaran dan metode pembayaran.                 |
| Delivery Management          | Penugasan kurir dan proses antar-jemput.          |
| Financial Management         | Pencatatan transaksi dan aktivitas keuangan.      |
| Application Configuration    | Pengaturan dan konfigurasi aplikasi.              |
| Audit & Activity             | Riwayat aktivitas dan pencatatan perubahan.       |

Pembagian tersebut merupakan pengelompokan berdasarkan fungsi. Tidak berarti setiap domain hanya memiliki satu tabel.

---

## 4. Prinsip Perancangan Database

### 4.1 Relational Data Model

Database menggunakan model relasional. Data disimpan dalam tabel yang memiliki hubungan berdasarkan primary key dan foreign key.

Relasi antartabel digunakan untuk menjaga konsistensi data serta menghindari penyimpanan informasi yang tidak diperlukan secara berulang.

### 4.2 Data Integrity

Setiap data harus memenuhi aturan integritas yang sesuai dengan kebutuhan sistem.

Penerapannya meliputi:

- Primary key untuk mengidentifikasi record.
- Foreign key untuk menjaga hubungan antartabel.
- Unique constraint untuk nilai yang harus unik.
- Not-null constraint untuk atribut wajib.
- Validasi pada backend untuk aturan bisnis.
- Transaksi database untuk proses yang membutuhkan konsistensi beberapa perubahan data.

### 4.3 Referential Integrity

Relasi antartabel harus mempertahankan konsistensi referensi.

Penghapusan dan perubahan data harus mempertimbangkan ketergantungan dengan tabel lain.

Kebijakan `CASCADE`, `RESTRICT`, atau `SET NULL` mengikuti kebutuhan masing-masing relasi dan implementasi migration.

### 4.4 Data Normalization

Struktur tabel dirancang untuk mengurangi duplikasi data dan menjaga konsistensi penyimpanan.

Denormalisasi hanya dapat diterapkan apabila memiliki alasan teknis atau kebutuhan bisnis yang jelas, serta tidak mengorbankan konsistensi data.

### 4.5 Transaction Management

Operasi yang melibatkan beberapa tabel dan harus berhasil atau gagal sebagai satu kesatuan perlu menggunakan transaksi database.

Contohnya adalah proses pencatatan pesanan beserta detailnya atau pencatatan pembayaran yang melibatkan beberapa perubahan data terkait.

---

## 5. Pengelolaan Data Operasional

Database mendukung siklus operasional laundry mulai dari penerimaan pakaian hingga pesanan diselesaikan.

Data pesanan, pelanggan, layanan, pembayaran, dan proses pengerjaan dikelola sebagai bagian dari domain operasional.

Status pesanan dan status layanan antar-jemput mengikuti aturan bisnis aplikasi. Perubahan status harus dilakukan melalui backend agar validasi dan otorisasi dapat diterapkan secara konsisten.

Data transaksi historis perlu dipertahankan sesuai kebutuhan pencatatan dan audit. Penghapusan data tidak boleh dilakukan sembarangan apabila dapat merusak riwayat transaksi.

---

## 6. Pengelolaan Keuangan

Database menyediakan penyimpanan untuk kebutuhan pencatatan dan pengelolaan keuangan aplikasi.

Data keuangan harus mempertahankan hubungan dengan transaksi sumber yang relevan.

Prinsip pengelolaannya:

- Transaksi keuangan harus memiliki sumber dan konteks yang jelas.
- Pembayaran dan pesanan harus dapat ditelusuri keterkaitannya.
- Perubahan data keuangan harus mengikuti otorisasi.
- Riwayat transaksi tidak boleh dihilangkan tanpa mekanisme yang sah.
- Data keuangan tidak boleh dianggap sebagai pendapatan atau pengeluaran hanya berdasarkan perubahan saldo.

Detail tabel keuangan, relasi, dan aturan pencatatan akan dijelaskan pada dokumentasi schema serta dokumentasi domain terkait.

---

## 7. Pengelolaan Identitas dan Hak Akses

Pengelolaan identitas dan otorisasi menggunakan mekanisme role dan permission pada backend.

Role utama aplikasi meliputi:

- Owner
- Admin
- Karyawan
- Kurir

Hak akses tidak hanya ditentukan oleh keberadaan akun pengguna, tetapi juga oleh role, permission, dan mekanisme otorisasi yang diterapkan backend.

Database juga memiliki mekanisme `user_permission_overrides`. Dampak mekanisme pemberian atau pencabutan permission individual terhadap kebijakan RBAC masih menjadi bagian dari audit keamanan yang perlu difinalisasi.

Detail hak akses dibahas pada dokumen:

- `authorization/ROLE_PERMISSION_DESIGN.md`
- `authorization/ROLE_PERMISSION_MATRIX.md`

---

## 8. Database Migration

Perubahan struktur database dikelola menggunakan Laravel Database Migrations.

Migration digunakan untuk:

- Membuat tabel.
- Mengubah struktur tabel.
- Menambahkan atau mengubah kolom.
- Membuat index dan constraint.
- Mengelola perubahan struktur yang diperlukan aplikasi.

Migration harus memiliki urutan eksekusi yang konsisten dan dapat digunakan pada instalasi database baru.

Migration yang telah diterapkan pada lingkungan berjalan tidak boleh diubah sembarangan. Perubahan lanjutan harus menggunakan migration baru agar riwayat perubahan struktur tetap dapat ditelusuri.

Dokumentasi lengkap terdapat pada `DATABASE_MIGRATIONS.md`.

---

## 9. Database Seeder

Laravel Database Seeders digunakan untuk menyiapkan data awal aplikasi.

Seeder dibagi berdasarkan tujuan penggunaannya.

### 9.1 Initial Setup Seeder

Digunakan untuk menyiapkan data dasar ketika aplikasi pertama kali dipasang, seperti:

- Role dan permission.
- Pengaturan awal aplikasi.
- Metode pembayaran bawaan.
- Waktu layanan.
- Layanan laundry.
- Proses pembuatan akun Owner pertama melalui setup interaktif.

Seeder konfigurasi harus mempertahankan nilai yang sudah disesuaikan pengguna ketika dijalankan ulang.

### 9.2 Demo dan Testing Seeder

Digunakan untuk menyediakan data contoh bagi pengembangan, demonstrasi, dan pengujian.

Data demo tidak boleh otomatis dimasukkan ke lingkungan produksi.

### 9.3 Idempotency

Seeder dirancang agar dapat dijalankan kembali tanpa menghasilkan duplikasi data dan tanpa menimpa konfigurasi yang telah diubah pengguna.

Detail penggunaan dan perintah eksekusi dijelaskan dalam `DATABASE_SEEDERS.md`.

---

## 10. Keamanan Database

Keamanan database merupakan bagian dari keamanan keseluruhan aplikasi.

Prinsip yang diterapkan:

1. Akses database dilakukan melalui backend.
2. Kredensial database disimpan melalui konfigurasi lingkungan dan tidak dimasukkan ke repository.
3. Password pengguna harus disimpan dalam bentuk hash.
4. Otorisasi dilakukan pada backend, bukan hanya dengan menyembunyikan antarmuka.
5. Operasi yang mengubah data harus melewati validasi.
6. Data transaksi dan aktivitas penting perlu memiliki mekanisme penelusuran.
7. Database operasional tidak boleh digunakan sebagai lingkungan pengujian destruktif.
8. Data demo dan data operasional harus dipisahkan.

---

## 11. Lingkungan Database

Lingkungan database harus dipisahkan berdasarkan tujuan penggunaan.

| Lingkungan  | Tujuan                                                   |
| ----------- | -------------------------------------------------------- |
| Development | Pengembangan dan pemeriksaan fitur.                      |
| Testing     | Pengujian otomatis dan validasi perubahan.               |
| Production  | Menjalankan aplikasi dengan data operasional sebenarnya. |

Setiap lingkungan harus memiliki konfigurasi koneksi database masing-masing.

Migration dan seeder harus dijalankan dengan memastikan target database sudah benar sebelum eksekusi.

Pengujian yang berpotensi menghapus atau mengubah data tidak boleh dijalankan pada database production.

---

## 12. Dokumentasi Terkait

Dokumen ini merupakan bagian dari dokumentasi System Design Laundry Management System.

Dokumen database lainnya:

| Dokumen                    | Keterangan                                          |
| -------------------------- | --------------------------------------------------- |
| `DATABASE_SCHEMA.md`       | Struktur tabel dan atribut database.                |
| `DATABASE_RELATIONSHIP.md` | Hubungan antartabel dan ERD.                        |
| `DATABASE_MIGRATIONS.md`   | Riwayat dan pengelolaan migration.                  |
| `DATABASE_SEEDERS.md`      | Pengelolaan initial setup dan demo/testing seeders. |

---

## 13. Catatan Finalisasi

Dokumen ini masih berstatus Draft dan perlu diverifikasi terhadap implementasi repository pada branch yang telah disetujui.

Hal-hal yang perlu diselesaikan sebelum status dokumen menjadi Final:

- Memastikan konfigurasi DBMS dan versi yang didukung.
- Memverifikasi pengelompokan domain terhadap seluruh migration dan model.
- Memastikan kebijakan relasi dan penghapusan data sesuai implementasi aktual.
- Menyelesaikan audit `user_permission_overrides`.
- Memastikan seluruh referensi dokumen terkait tersedia.
- Memastikan tidak ada perbedaan antara dokumentasi dan implementasi.
