# Laundry Management System

**Aplikasi manajemen operasional laundry berbasis web untuk mengelola pesanan, pelanggan, pembayaran, pengantaran, dan laporan bisnis dalam satu sistem terintegrasi.**

Laundry Management System dikembangkan untuk membantu operasional usaha laundry menjadi lebih terstruktur, efisien, dan mudah dipantau melalui satu platform.

## Tentang Proyek

Laundry Management System merupakan aplikasi manajemen laundry yang dirancang dengan pendekatan monorepo. Sistem ini terdiri dari backend API, dashboard operasional, dan landing page yang saling terintegrasi.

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

- PHP dan Composer
- Node.js dan npm
- MariaDB atau MySQL
- Git

Versi dependency yang digunakan mengikuti konfigurasi pada masing-masing direktori aplikasi.

## Memulai Pengembangan

Clone repository:

```bash
git clone https://github.com/Difarft2/laundry-management-system.git
cd laundry-management-system
```

Setiap komponen aplikasi memiliki dependency dan konfigurasi masing-masing. Masuk ke direktori komponen yang ingin dijalankan dan ikuti panduan instalasi sesuai konfigurasi proyek.

### Backend

```bash
cd backend
composer install
```

### Dashboard

```bash
cd dashboard
npm install
```

### Landing Page

```bash
cd landingpage
npm install
```

Konfigurasi environment, database, dan perintah untuk menjalankan setiap aplikasi mengikuti dokumentasi masing-masing komponen.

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

## Versi

**Current Release: v1.0.0**

Rilis awal Laundry Management System.

## Lisensi

Informasi lisensi dan ketentuan penggunaan proyek mengikuti file lisensi yang tersedia di repository.
