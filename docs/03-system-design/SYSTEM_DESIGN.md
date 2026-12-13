# SYSTEM DESIGN
## Sistem Manajemen Operasional dan Keuangan Laundry Management System

**Versi:** 0.1
**Status:** Draf Awal
**Tanggal:** 10 Desember 2026

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen

Dokumen System Design menjelaskan rancangan teknis Sistem Manajemen Operasional dan Keuangan Laundry Management System.

Dokumen ini menjadi acuan untuk memahami:
- Arsitektur aplikasi.
- Pembagian tanggung jawab setiap komponen.
- Komunikasi antara frontend dan backend.
- Pengelolaan data dan database.
- Autentikasi dan otorisasi pengguna.
- Keamanan aplikasi.
- Infrastruktur dan proses deployment.

### 1.2 Ruang Lingkup

System Design mencakup rancangan teknis untuk:
1. Backend dan REST API.
2. Dashboard operasional dan administrasi.
3. Website landing page dan pelacakan pesanan.
4. Database.
5. Autentikasi dan manajemen hak akses.
6. Integrasi antarmodul.
7. Keamanan aplikasi.
8. Deployment dan lingkungan pengembangan.

### 1.3 Hubungan dengan Dokumen Lain

Dokumen ini menggunakan PRD Laundry Management System sebagai acuan kebutuhan sistem.

| Dokumen | Fungsi |
|---|---|
| Project Overview | Menjelaskan gambaran umum proyek |
| Product Requirements Document | Menjelaskan kebutuhan dan perilaku sistem |
| System Design | Menjelaskan rancangan teknis sistem |
| Database Design | Menjelaskan struktur dan relasi database |
| API Design | Menjelaskan kontrak komunikasi API |
| Security Design | Menjelaskan rancangan keamanan |

---

## 2. Teknologi Sistem

Berdasarkan informasi teknologi proyek yang telah diketahui, sistem menggunakan komponen berikut.

| Komponen | Teknologi | Tanggung Jawab |
|---|---|---|
| Backend | Laravel | Business logic dan REST API |
| Bahasa Backend | PHP | Implementasi backend |
| Frontend Dashboard | Vue.js | Antarmuka operasional dan administrasi |
| Frontend Build Tool | Vite | Development dan build frontend |
| Styling | Tailwind CSS | Pengaturan tampilan |
| Landing Page | Nuxt | Website publik |
| Database | MariaDB | Penyimpanan data |
| Authentication | Laravel Sanctum | Autentikasi API |
| Authorization | Spatie Laravel Permission | Role dan permission |

**Catatan:** Daftar tersebut merupakan teknologi yang diketahui dari konteks proyek. Versi dependensi, konfigurasi aktual, serta penggunaan setiap komponen harus diverifikasi dari repository sebelum dinyatakan sebagai spesifikasi final.

---

## 3. Arsitektur Sistem

### 3.1 Gambaran Umum

Sistem dirancang menggunakan pendekatan pemisahan frontend dan backend.

Frontend bertanggung jawab terhadap interaksi pengguna, sedangkan backend menangani autentikasi, validasi, business logic, otorisasi, dan pengelolaan data.

Komponen utama:

1. **Laravel Backend:** pusat pemrosesan aplikasi.
2. **Vue Dashboard:** antarmuka operasional, keuangan, dan administrasi.
3. **Nuxt Website:** antarmuka publik untuk informasi dan pelacakan pesanan.
4. **MariaDB:** penyimpanan data aplikasi.

### 3.2 Diagram Arsitektur Konseptual

```mermaid
flowchart TB
    Owner[Owner]
    Admin[Admin]
    Employee[Karyawan]
    Courier[Kurir]
    Customer[Pelanggan]

    subgraph Frontend
        Dashboard[Vue Dashboard]
        Website[Nuxt Website]
    end

    subgraph Backend
        API[Laravel REST API]
        Auth[Authentication]
        Permission[Authorization]
        Business[Business Logic]
    end

    Database[(MariaDB)]

    Owner --> Dashboard
    Admin --> Dashboard
    Employee --> Dashboard
    Courier --> Dashboard
    Customer --> Website

    Dashboard --> API
    Website --> API

    API --> Auth
    Auth --> Permission
    Permission --> Business
    Business --> Database
```

Diagram tersebut merupakan gambaran konseptual, bukan representasi seluruh koneksi dan implementasi aktual.

### 3.3 Tanggung Jawab Backend

Laravel menjadi pusat pemrosesan aplikasi dan bertanggung jawab terhadap:

- Autentikasi pengguna.
- Pemeriksaan permission.
- Validasi data.
- Pengelolaan pelanggan.
- Pengelolaan layanan laundry.
- Pengelolaan pesanan.
- Pengelolaan pembayaran.
- Pengelolaan proses laundry.
- Pengelolaan tugas kurir.
- Pengelolaan pemasukan dan pengeluaran.
- Pengelolaan refund.
- Penyediaan laporan.
- Penyimpanan dan pengambilan data.

Seluruh aturan bisnis yang memengaruhi integritas data harus diterapkan pada backend.

### 3.4 Tanggung Jawab Frontend

**Vue Dashboard**

Digunakan oleh pengguna internal untuk menjalankan aktivitas operasional, keuangan, dan administrasi sesuai hak akses masing-masing.

**Nuxt Website**

Digunakan untuk kebutuhan publik seperti:
- Informasi layanan.
- Informasi usaha.
- Pelacakan status pesanan.

Data publik harus disaring oleh backend agar informasi internal tidak terekspos.

---

## 4. Arsitektur Modul

Sistem dibagi berdasarkan domain fungsional.

### 4.1 Domain Operasional

Menangani kegiatan utama laundry:
- Pelanggan.
- Layanan.
- Pesanan.
- Pembayaran.
- Proses laundry.
- Pengiriman dan pengambilan.

### 4.2 Domain Keuangan

Menangani pencatatan keuangan:
- Pemasukan.
- Pengeluaran.
- Akun kas.
- Transfer kas.
- Pembayaran pengeluaran.
- Refund.
- Laporan keuangan.

Rancangan modul keuangan harus mengikuti keputusan bisnis yang telah ditetapkan dalam PRD. Pemasukan dari transaksi laundry dan pengeluaran harus dapat ditelusuri sebagai pencatatan yang berbeda.

### 4.3 Domain Administrasi

Menangani pengelolaan sistem:
- Pengguna.
- Role.
- Permission.
- Persetujuan.
- Pengaturan sistem.

### 4.4 Domain Publik

Menangani interaksi pelanggan tanpa harus masuk ke dashboard internal:
- Landing page.
- Informasi layanan.
- Pelacakan pesanan.

---

## 5. Arsitektur Database

### 5.1 Prinsip Perancangan

Database menggunakan MariaDB sebagai sistem penyimpanan relasional.

Prinsip yang diterapkan:
- Relasi data harus konsisten.
- Setiap transaksi memiliki identitas yang jelas.
- Data pembayaran tidak dicampur dengan status proses laundry.
- Status operasional dan status pengiriman dipisahkan.
- Perubahan data penting harus dapat ditelusuri.
- Penghapusan data transaksi harus mempertimbangkan integritas historis.

### 5.2 Kelompok Data

Secara konseptual, data dapat dikelompokkan menjadi:

| Kelompok | Cakupan |
|---|---|
| Identity & Access | Pengguna, role, permission |
| Customer | Data pelanggan |
| Service | Jenis dan tarif layanan |
| Order | Pesanan dan detail pesanan |
| Laundry Process | Tahapan pengerjaan laundry |
| Payment | Pembayaran pesanan |
| Logistics | Tugas pickup dan delivery |
| Finance | Pemasukan, pengeluaran, akun kas, refund |
| Reporting | Data pendukung laporan |
| Audit | Riwayat aktivitas penting |
| Configuration | Pengaturan aplikasi |

Pengelompokan ini belum merupakan daftar tabel database final.

### 5.3 Relasi Database

Relasi tabel, foreign key, indeks, constraint, dan struktur kolom akan ditentukan melalui pemeriksaan migration dan model Laravel yang benar-benar digunakan.

**Tidak ada struktur tabel atau relasi yang dianggap final sebelum diverifikasi terhadap implementasi.**

---

## 6. Arsitektur API

### 6.1 Prinsip API

Komunikasi antara frontend dan backend dilakukan melalui API.

Backend menjadi sumber utama untuk:
- Validasi input.
- Pemeriksaan autentikasi.
- Pemeriksaan permission.
- Pemrosesan transaksi.
- Pengelolaan status.
- Pengambilan data.

### 6.2 Pembagian API

API dikelompokkan berdasarkan domain:

1. Authentication API.
2. User Management API.
3. Customer API.
4. Service API.
5. Order API.
6. Payment API.
7. Laundry Process API.
8. Courier API.
9. Finance API.
10. Refund API.
11. Reporting API.
12. Public Tracking API.

Nama endpoint, HTTP method, payload, response, dan middleware harus disesuaikan dengan route aktual dalam repository.

### 6.3 Penanganan Kesalahan

API perlu memberikan respons yang konsisten untuk:
- Permintaan berhasil.
- Validasi gagal.
- Pengguna belum terautentikasi.
- Pengguna tidak memiliki permission.
- Data tidak ditemukan.
- Konflik perubahan data.
- Kesalahan server.

---

## 7. Autentikasi dan Otorisasi

### 7.1 Autentikasi

Sistem menggunakan Laravel Sanctum sebagai komponen autentikasi API.

Pengguna harus terautentikasi sebelum mengakses endpoint internal yang dilindungi.

### 7.2 Otorisasi

Pengelolaan role dan permission menggunakan Spatie Laravel Permission.

Role utama:
- Owner.
- Admin.
- Karyawan.
- Kurir.

### 7.3 Prinsip Hak Akses

1. Hak akses ditentukan oleh permission.
2. Frontend menyesuaikan tampilan menu dan tindakan berdasarkan hak akses.
3. Backend tetap menjadi sumber kebenaran otorisasi.
4. Pengguna tanpa permission tidak boleh menjalankan tindakan yang dilindungi.
5. Pembatasan akses harus diterapkan pada endpoint, bukan hanya tampilan.

### 7.4 Akses Publik

Endpoint publik hanya boleh menyediakan data yang memang diperuntukkan bagi pelanggan.

Informasi internal, data keuangan, informasi pengguna, dan data sensitif tidak boleh disertakan dalam respons publik.

---

## 8. Keamanan Sistem

Rancangan keamanan mencakup beberapa lapisan:

### 8.1 Application Security
- Validasi input backend.
- Proteksi endpoint.
- Pemeriksaan permission.
- Penanganan error tanpa membocorkan informasi sensitif.
- Perlindungan autentikasi dan sesi.

### 8.2 Database Security
- Kredensial database tidak disimpan dalam repository publik.
- Hak akses database dibatasi sesuai kebutuhan.
- Data transaksi dijaga konsistensinya.
- Database pengujian dipisahkan dari database operasional.

### 8.3 Data Protection
- Informasi pribadi pelanggan dibatasi berdasarkan kebutuhan akses.
- Informasi publik dipisahkan dari data internal.
- Aktivitas penting dapat ditelusuri melalui mekanisme audit.

### 8.4 Environment Protection
Lingkungan development, testing, dan production harus dipisahkan.

Pengujian atau migrasi tidak boleh diarahkan ke database operasional tanpa persetujuan eksplisit.

---

## 9. Alur Komunikasi Sistem

### 9.1 Dashboard Internal

```mermaid
sequenceDiagram
    actor User as Pengguna
    participant UI as Vue Dashboard
    participant API as Laravel API
    participant Auth as Authentication
    participant DB as MariaDB

    User->>UI: Melakukan tindakan
    UI->>API: Mengirim request
    API->>Auth: Memeriksa autentikasi dan permission
    Auth-->>API: Hasil pemeriksaan
    API->>DB: Memproses atau mengambil data
    DB-->>API: Hasil query
    API-->>UI: Response API
    UI-->>User: Menampilkan hasil
```

### 9.2 Website Publik

```mermaid
sequenceDiagram
    actor Customer as Pelanggan
    participant Web as Nuxt Website
    participant API as Laravel API
    participant DB as MariaDB

    Customer->>Web: Membuka halaman publik
    Web->>API: Meminta informasi publik
    API->>DB: Mengambil data yang diperlukan
    DB-->>API: Data
    API-->>Web: Data yang telah disaring
    Web-->>Customer: Menampilkan informasi
```

---

## 10. Infrastruktur dan Deployment

Arsitektur deployment harus mendukung pemisahan komponen:

- Laravel sebagai backend/API.
- Vue sebagai dashboard frontend.
- Nuxt sebagai website publik.
- MariaDB sebagai database.

Detail berikut masih harus diverifikasi:
- Apakah frontend dan backend berada pada domain yang sama atau berbeda.
- Web server yang digunakan.
- Konfigurasi reverse proxy.
- Pengelolaan HTTPS.
- Penyimpanan file.
- Queue dan scheduler.
- Strategi backup.
- Monitoring dan logging.
- Prosedur deployment dan rollback.

---

## 11. Prinsip Pengembangan Sistem

Pengembangan dan pemeliharaan sistem mengikuti prinsip:

1. **Single Source of Truth:** backend menjadi sumber kebenaran untuk aturan bisnis dan hak akses.
2. **Separation of Concerns:** setiap komponen memiliki tanggung jawab yang jelas.
3. **Data Integrity:** transaksi harus menjaga konsistensi data.
4. **Least Privilege:** pengguna hanya mendapatkan hak akses yang diperlukan.
5. **Maintainability:** kode dan modul harus mudah dipelihara.
6. **Backward Compatibility:** perubahan internal harus mempertimbangkan kompatibilitas API yang masih digunakan.
7. **Non-Destructive Changes:** perubahan database dan data harus menghindari kehilangan data yang tidak disengaja.

---

## 12. Hal yang Harus Diverifikasi

Bagian ini menjadi daftar pekerjaan sebelum dokumen System Design ditetapkan sebagai dokumentasi final.

| No. | Area | Hal yang harus diperiksa |
|---|---|---|
| 1 | Repository | Struktur direktori backend dan frontend |
| 2 | Backend | Versi Laravel, PHP, dan dependensi |
| 3 | Frontend | Struktur Vue, Vite, dan Nuxt |
| 4 | Database | Seluruh migration, model, dan relasi |
| 5 | API | Daftar route dan middleware |
| 6 | Authentication | Implementasi Sanctum dan mekanisme sesi |
| 7 | Authorization | Role, permission, dan pemeriksaan akses |
| 8 | Business Logic | Implementasi transaksi operasional dan keuangan |
| 9 | Audit | Mekanisme pencatatan aktivitas |
| 10 | Security | Validasi, proteksi endpoint, dan pengelolaan rahasia |
| 11 | Deployment | Server, domain, web server, dan konfigurasi |
| 12 | Integration | Layanan eksternal dan proses komunikasi |

---

## 13. Status Dokumen

Dokumen ini merupakan draf awal rancangan sistem.

Informasi yang sudah diketahui digunakan sebagai dasar penyusunan arsitektur konseptual. Detail implementasi yang belum diperiksa sengaja ditandai untuk diverifikasi.

Dokumen ini belum boleh dianggap sebagai dokumentasi final sebelum:
- Struktur repository diperiksa.
- Implementasi database dan API dicocokkan.
- Mekanisme keamanan diverifikasi.
- Diagram arsitektur disesuaikan dengan kondisi aktual.
- Kebutuhan dalam PRD diselaraskan dengan implementasi.

**Status: Draf untuk ditinjau dan dikembangkan.**
