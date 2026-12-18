# Laundry Management System

**Aplikasi manajemen operasional laundry berbasis web untuk mengelola pesanan, pelanggan, pembayaran, pengantaran, dan laporan bisnis dalam satu sistem terintegrasi.**

Laundry Management System dikembangkan untuk membantu operasional usaha laundry menjadi lebih terstruktur, efisien, dan mudah dipantau melalui satu platform.

## Tentang Proyek

Laundry Management System merupakan aplikasi manajemen laundry yang dirancang dengan pendekatan **monorepo**. Sistem ini terdiri dari backend API, dashboard operasional, dan landing page yang saling terintegrasi.

Proyek ini berfokus pada digitalisasi proses bisnis laundry, mulai dari penerimaan pakaian, pemrosesan pesanan, pembayaran, hingga penyelesaian dan pengambilan pesanan.

## Fitur Utama

- **Manajemen Pesanan** — Mengelola penerimaan, detail layanan, berat pakaian, dan status pesanan.
- **Manajemen Pelanggan** — Mengelola data pelanggan dan riwayat transaksi.
- **Manajemen Layanan** — Mengelola jenis layanan dan tarif laundry.
- **Manajemen Pembayaran** — Pencatatan pembayaran dengan berbagai metode pembayaran.
- **Manajemen Pengantaran** — Mengelola penugasan kurir dan proses pengantaran pesanan.
- **Pelacakan Pesanan** — Memungkinkan pelanggan memantau status pesanan.
- **Manajemen Pengguna dan Hak Akses** — Pengaturan akses berdasarkan peran pengguna.
- **Laporan dan Riwayat** — Menyediakan informasi operasional dan keuangan.
- **Integrasi WhatsApp** — Mendukung komunikasi melalui WAHA WhatsApp Gateway.
- **Integrasi Landing Page** — Menghubungkan website publik dengan backend melalui komunikasi server-to-server.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel, PHP |
| Dashboard | Vue.js, TypeScript |
| Frontend Build Tool | Vite |
| Landing Page | Nuxt |
| Styling | Tailwind CSS |
| Database | MariaDB |
| API Authentication | Laravel Sanctum |
| Authorization | Spatie Laravel Permission |
| Package Manager Frontend | pnpm |
| WhatsApp Gateway | WAHA |
| Version Control | Git |

## Struktur Repository

Repository ini menggunakan pendekatan monorepo untuk mengelola beberapa aplikasi dalam satu repository.

```text
laundry-management-system/
├── backend/          # Backend API dan business logic
├── dashboard/        # Dashboard operasional
├── landingpage/      # Website publik
├── docs/             # Dokumentasi proyek
├── .vscode/          # Konfigurasi workspace
├── .editorconfig
├── .gitattributes
├── .gitignore
└── README.md
```

### Komponen Aplikasi

| Direktori | Deskripsi |
|---|---|
| `backend/` | API, autentikasi, database, dan business logic |
| `dashboard/` | Antarmuka pengelolaan operasional laundry |
| `landingpage/` | Website publik untuk informasi layanan |
| `docs/` | Dokumentasi kebutuhan, desain sistem, API, dan pengujian |

## Persyaratan Sistem

Sebelum menjalankan proyek, pastikan lingkungan pengembangan telah memiliki:

- PHP sesuai persyaratan dependency Laravel.
- Composer.
- Node.js.
- pnpm.
- MariaDB atau MySQL.
- Git.
- WAHA Server (opsional, jika ingin menggunakan integrasi WhatsApp).

Versi dependency yang digunakan mengikuti konfigurasi pada masing-masing direktori aplikasi.

## Memulai Pengembangan

Ikuti langkah instalasi berikut untuk menjalankan seluruh komponen Laundry Management System di lingkungan lokal.

### 1. Clone Repository

```bash
git clone https://github.com/Difarft2/laundry-management-system.git

cd laundry-management-system
```

---

### 2. Backend (Laravel API)

Backend merupakan komponen utama yang menangani business logic, autentikasi, database, pengelolaan pesanan, pembayaran, dan integrasi layanan eksternal.

#### Install Dependency

Masuk ke direktori backend:

```bash
cd backend
```

Install dependency menggunakan Composer:

```bash
composer install
```

#### Konfigurasi Environment

Salin file konfigurasi environment:

```bash
cp .env.example .env
```

Buka file `.env`, kemudian sesuaikan konfigurasi berikut.

**A. Database Configuration**

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laundry_management
DB_USERNAME=root
DB_PASSWORD=
```

Pastikan database `laundry_management` sudah dibuat pada MariaDB atau MySQL sebelum menjalankan migration.

**B. Landing Page Integration**

Konfigurasi ini digunakan untuk komunikasi antara Backend dan server Landing Page menggunakan shared secret.

```env
# Shared secret with landing page server
# Never exposed to browser
LANDING_API_KEY=your_landing_api_secret
LANDING_URL=http://localhost:3000
```

Keterangan:

| Variabel | Fungsi |
|---|---|
| `LANDING_API_KEY` | Secret key untuk autentikasi komunikasi Backend dengan Landing Page. |
| `LANDING_URL` | Alamat server Landing Page. |

Pastikan `LANDING_API_KEY` menggunakan nilai yang sama dengan konfigurasi integrasi pada server Landing Page.

**C. WAHA WhatsApp Gateway**

Konfigurasi berikut digunakan untuk menghubungkan Backend dengan WAHA sebagai gateway komunikasi WhatsApp.

```env
# WAHA WhatsApp Gateway
WAHA_BASE_URL=https://your-waha-domain.com
WAHA_API_KEY=your_waha_api_key
WAHA_SESSION=test
```

Keterangan:

| Variabel | Fungsi |
|---|---|
| `WAHA_BASE_URL` | URL server WAHA. |
| `WAHA_API_KEY` | API Key untuk autentikasi permintaan ke WAHA. |
| `WAHA_SESSION` | Nama session WhatsApp yang digunakan. |

Sesuaikan nilai konfigurasi dengan instalasi WAHA yang digunakan.

**Catatan keamanan:**

- Jangan menggunakan secret asli pada file README atau repository publik.
- Jangan mengekspos API Key WAHA ke browser.
- Jangan membagikan shared secret Landing Page kepada frontend.
- Pastikan file `.env` tidak ikut di-commit ke Git.

#### Generate Application Key

Setelah konfigurasi environment selesai, jalankan:

```bash
php artisan key:generate
```

#### Database Migration dan Seeder

Jalankan migration dan seeder untuk membuat struktur database sekaligus mengisi data awal aplikasi.

```bash
php artisan migrate --seed
```

Pastikan proses migration dan seeder berhasil sebelum melanjutkan ke tahap berikutnya.

#### Bootstrap Admin Pertama

Buat akun Admin pertama menggunakan perintah:

```bash
php artisan rbac:bootstrap-admin
```

Perintah tersebut digunakan untuk membuat akun Admin pertama yang akan digunakan untuk mengelola pengguna dan hak akses aplikasi.

#### Menjalankan Backend

Jalankan development server:

```bash
php artisan serve
```

Backend secara default dapat diakses melalui:

```text
http://127.0.0.1:8000
```

---

### 3. Dashboard (Vue.js)

Dashboard merupakan antarmuka utama untuk mengelola operasional laundry berdasarkan role dan permission pengguna.

Buka terminal baru dan masuk ke direktori dashboard dari root repository:

```bash
cd dashboard
```

Install dependency menggunakan pnpm:

```bash
pnpm install
```

Sesuaikan konfigurasi environment Dashboard jika diperlukan, terutama alamat Backend API.

Jalankan development server:

```bash
pnpm dev
```

Dashboard dapat diakses melalui alamat yang ditampilkan oleh Vite pada terminal.

---

### 4. Landing Page (Nuxt)

Landing Page merupakan website publik yang menyediakan informasi layanan laundry dan fitur yang dapat diakses pelanggan.

Buka terminal baru dan masuk ke direktori landing page dari root repository:

```bash
cd landingpage
```

Install dependency menggunakan pnpm:

```bash
pnpm install
```

Sesuaikan konfigurasi environment Landing Page sesuai kebutuhan integrasi Backend.

Jalankan development server:

```bash
pnpm dev
```

Landing Page secara default menggunakan alamat development Nuxt yang ditampilkan pada terminal, umumnya:

```text
http://localhost:3000
```

Pastikan konfigurasi shared secret antara Backend dan Landing Page sesuai dengan implementasi integrasi yang digunakan.

---

### 5. Menjalankan Seluruh Komponen

Setelah seluruh dependency terpasang dan konfigurasi selesai, jalankan masing-masing komponen menggunakan terminal terpisah.

| Komponen | Perintah | Default Address |
|---|---|---|
| Backend | `php artisan serve` | `http://127.0.0.1:8000` |
| Dashboard | `pnpm dev` | Sesuai output Vite |
| Landing Page | `pnpm dev` | `http://localhost:3000` |

Pastikan Backend berjalan sebelum Dashboard dan Landing Page digunakan untuk mengakses layanan API.

## Akun Pengujian (Testing Accounts)

Laundry Management System menggunakan empat role utama untuk mengatur hak akses pengguna.

Berikut kredensial akun pengujian yang digunakan pada lingkungan development/demo.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@admin.com` | `dimasfata123` |
| Owner | `owner@owner.com` | `dimasfata123` |
| Karyawan | `karyawan@karyawan.com` | `dimasfata123` |
| Kurir | `kurir@kurir.com` | `dimasfata123` |

### Deskripsi Role

| Role | Hak Akses |
|---|---|
| **Admin** | Mengelola administrasi sistem, pengguna, dan hak akses. |
| **Owner** | Mengelola operasional dan informasi bisnis laundry. |
| **Karyawan** | Menjalankan aktivitas operasional dan pengelolaan pesanan. |
| **Kurir** | Mengelola tugas pengantaran dan penjemputan pesanan. |

### Langkah Menyiapkan Akun Pengujian

1. Jalankan migration dan seeder database.
2. Buat akun Admin pertama menggunakan `php artisan rbac:bootstrap-admin`.
3. Login ke Dashboard menggunakan akun Admin.
4. Buat akun Owner melalui fitur manajemen pengguna.
5. Buat akun Karyawan melalui fitur manajemen pengguna.
6. Buat akun Kurir melalui fitur manajemen pengguna.
7. Sesuaikan email, password, dan role masing-masing akun berdasarkan tabel kredensial di atas.
8. Login menggunakan masing-masing akun untuk menguji pembatasan akses berdasarkan role dan permission.

**Penting:**

- Kredensial di atas merupakan akun pengujian dan bukan akun yang otomatis tersedia setelah menjalankan migration.
- Akun Admin pertama dibuat melalui perintah bootstrap.
- Akun Owner, Karyawan, dan Kurir dibuat melalui fitur manajemen pengguna.
- Password demo hanya diperuntukkan bagi lingkungan development atau testing.
- Jangan menggunakan kredensial tersebut pada lingkungan production.

## Dokumentasi

Dokumentasi lengkap proyek tersedia di direktori [`docs/`](./docs/).

Dokumentasi mencakup:

- Project Overview
- Requirements dan Feature Matrix
- System Design dan Architecture
- Database Design
- API Reference
- User Manual
- Testing Documentation

## Pengembangan

Repository menggunakan dua branch utama:

| Branch | Kegunaan |
|---|---|
| `main` | Versi stabil dan rilis aplikasi |
| `develop` | Pengembangan fitur dan perbaikan |

Versi rilis menggunakan Git Tags untuk menandai setiap versi aplikasi.

### Alur Pengembangan

1. Pengembangan fitur dan perbaikan dilakukan pada branch `develop` atau branch fitur.
2. Perubahan diuji sebelum digabungkan ke branch `main`.
3. Branch `main` digunakan untuk menyimpan versi stabil aplikasi.
4. Setiap rilis ditandai menggunakan Git Tags.

## Lisensi

Informasi lisensi dan ketentuan penggunaan proyek mengikuti file lisensi yang tersedia di repository.
