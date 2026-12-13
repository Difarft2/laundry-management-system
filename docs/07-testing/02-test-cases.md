# Test Cases — Laundry Management Systemment System


| ID | Area | Skenario utama | Expected result |
|---|---|---|---|
| TC-AUTH-01 | Autentikasi | Login dengan kredensial valid | Sesi/token terbentuk dan identitas sesuai akun |
| TC-AUTH-02 | Autentikasi | Login dengan kredensial tidak valid | Ditolak tanpa membocorkan informasi sensitif |
| TC-AUTH-03 | Autentikasi | Mengakses endpoint terlindungi tanpa token | Ditolak dengan 401 |
| TC-RBAC-01 | Hak akses | Role mengakses endpoint tanpa permission | Ditolak dengan 403 |
| TC-RBAC-02 | Hak akses | Memeriksa matriks permission empat role | Akses sesuai kontrak Owner/Admin/Karyawan/Kurir |
| TC-USER-01 | Pengguna | Mengelola pengguna sesuai permission | Operasi valid berhasil; operasi terlarang ditolak |
| TC-ORDER-01 | Pesanan | Membuat pesanan dengan data valid | Pesanan dan detail tersimpan konsisten |
| TC-ORDER-02 | Pesanan | Mengirim input wajib yang kosong/tidak valid | Validasi menolak input |
| TC-ORDER-03 | Pesanan | Membatalkan pesanan pada status yang tidak diizinkan | Transisi ditolak |
| TC-ORDER-04 | Pesanan | Menyelesaikan pesanan setelah proses selesai dan diterima | Status akhir mengikuti aturan bisnis |
| TC-PAY-01 | Pembayaran | Mencatat pembayaran valid | Pembayaran tercatat dan saldo/relasi sesuai |
| TC-PAY-02 | Pembayaran | Mengulang request pembayaran yang sama | Tidak terjadi pencatatan ganda |
| TC-PAY-03 | Pembayaran | Pembayaran melebihi sisa tagihan atau nominal tidak valid | Ditolak sesuai validasi |
| TC-LAUNDRY-01 | Proses laundry | Mengubah status proses oleh role yang berwenang | Transisi yang diizinkan berhasil |
| TC-LAUNDRY-02 | Proses laundry | Owner/Admin mencoba mutasi yang hanya boleh dilakukan Karyawan | Ditolak server-side |
| TC-DELIVERY-01 | Antar-jemput | Membuat dan menugaskan tugas antar-jemput | Relasi pesanan/tugas tersimpan benar |
| TC-DELIVERY-02 | Antar-jemput | Kurir memperbarui status tugas sesuai urutan | Status valid berhasil; transisi invalid ditolak |
| TC-DELIVERY-03 | Antar-jemput | Role yang tidak berwenang mengubah status tugas | Ditolak server-side |
| TC-TRACK-01 | Pelacakan publik | Melacak kode pesanan valid | Informasi status publik yang diizinkan tampil |
| TC-TRACK-02 | Pelacakan publik | Melacak kode tidak dikenal | Respons tidak membocorkan data pesanan lain |
| TC-FIN-01 | Keuangan | Pendapatan diakui ketika pesanan selesai setelah diskon | Nilai mengikuti kontrak pengakuan pendapatan |
| TC-FIN-02 | Keuangan | DP pada pesanan belum selesai | Dicatat sebagai uang muka pelanggan, bukan pendapatan |
| TC-FIN-03 | Keuangan | Pengeluaran terjadi dan pembayaran pengeluaran dicatat | Beban dan arus kas dibedakan sesuai waktu kejadian |
| TC-FIN-04 | Keuangan | Transfer antar akun kas | Tidak dihitung sebagai pendapatan atau beban |
| TC-REF-01 | Refund | Karyawan mengajukan refund | Permintaan tercatat; belum dianggap dibayar |
| TC-REF-02 | Refund | Owner menyetujui/menolak/membayar refund | Hanya Owner yang dapat melakukan tindakan tersebut |
| TC-REF-03 | Refund | Admin/Kurir mencoba mengakses endpoint refund | Ditolak dengan 403 |
| TC-REF-04 | Refund | Pembayaran refund diulang | Tidak terjadi double posting |
| TC-REPORT-01 | Laporan | Membandingkan laporan dengan transaksi sumber | Agregat sesuai aturan periode dan status |
| TC-API-01 | API | Memeriksa endpoint V1 yang masih aktif | Endpoint kompatibilitas yang aktif tetap berfungsi |
| TC-API-02 | API | Memeriksa endpoint yang sudah retired | Endpoint retired tidak dianggap tersedia; respons sesuai kontrak (mis. 404) |
| TC-FE-01 | Frontend | Type-check dashboard | Tidak ada error TypeScript |
| TC-FE-02 | Frontend | Build dashboard | Build selesai dengan exit code 0 |

## Aturan expected result

1. Nilai uang dibandingkan terhadap data transaksi sumber, bukan hanya tampilan dashboard.
2. Permission harus diuji di backend, bukan hanya dengan menyembunyikan tombol/menu.
3. Status pesanan dan tugas antar-jemput harus mengikuti transisi yang diperbolehkan.
4. Endpoint retired, backend-only, domain-logic-only, dan fitur yang belum diimplementasikan harus dibedakan; jangan menguji atau mendokumentasikannya seolah-olah endpoint/UI aktif.
5. Setiap skenario manual harus memiliki kolom hasil aktual dan bukti sebelum diberi status `PASS`.
