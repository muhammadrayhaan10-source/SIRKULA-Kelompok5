# SIRKULA: Platform Digital Preloved, Tukar Tambah, dan Peminjaman Barang

Proyek **UAS Pengembangan Perangkat Lunak Web (Framework)** dan **Pemrograman Basis Data**, Kelompok 5, Fakultas Vokasi Universitas Airlangga.
Dibangun dengan **Laravel 13** dan **PostgreSQL**, memakai template Acorn (Bootstrap 5) untuk tampilan.

## 1. Deskripsi Aplikasi

SIRKULA memfasilitasi sirkulasi barang antar-komunitas lewat tiga layanan dalam satu aplikasi: **Preloved** (jual-beli barang bekas), **Tukar Tambah** (barang ditukar dengan membayar selisih), dan **Sewa Barang** (penyewaan dengan deposit). Masalah yang diselesaikan: transaksi barang bekas, tukar tambah, dan sewa antar-komunitas rawan penipuan dan tidak terstruktur. SIRKULA menyediakan:

- **SirkulaPay Escrow:** dana pembeli ditahan dan baru dicairkan ke penjual setelah barang lolos pengecekan.
- **SafeZone Verified:** serah terima hanya di titik kumpul terverifikasi (foodcourt, taman, mall, kampus).
- Dompet, penarikan dana ke e-wallet, voucher, chat, tiket bantuan, dan ulasan bintang 1 sampai 5.

## 2. Anggota dan Pembagian Peran

Pembagian mengikuti tabel kelompok 3 anggota pada ketentuan UAS. Tiap anggota mengerjakan seluruh lapisan bagiannya (migration, model, controller, validasi, tampilan, pengujian); anggota lain membantu lewat pull request dan code review.

| Anggota | NIM | Tanggung jawab utama | Master | Transaksi |
|---|---|---|---|---|
| Muhammad Rayhaan Al Raasyid | 434251021 | Repository dan branch, autentikasi (login, registrasi, OTP), RBAC (tabel `roles`, middleware `CheckRole`), seeder akun | M1 Kategori Barang | T1 Pemesanan, T2 Pengajuan Listing |
| Hanif Ahmad Sangaji | 434251024 | Layout Blade, halaman Guest (katalog publik), dashboard setiap role | M2 SafeZone | T3 Serah Terima & Pengecekan, T4 Penawaran Tukar Tambah |
| Azuan Syahril | 434251023 | Pengujian otomatis, laporan Query Builder, README dan ERD, Docker | M3 Barang (Listing) | T5 Pengembalian Sewa |

> Urutan anggota mengikuti sampul dokumen UTS; ubah tabel ini bila pembagian sebenarnya berbeda.

## 3. Role-Based Access Control (RBAC)

| Peran | Keterangan | Implementasi |
|---|---|---|
| **Guest** | Pengunjung belum login | Hanya halaman baca (katalog, detail barang, profil penjual), login, dan registrasi |
| **Role 2: USER** | Pengguna (pembeli sekaligus penjual) | Keranjang, pesanan, listing sendiri, dompet, chat, tiket miliknya |
| **Role 1: ADMIN** | Pengelola | Data master, moderasi listing, penarikan dana, tiket, laporan, kelola pengguna |

- Peran **disimpan di database**: tabel `roles` (`role_id`, `kode`, `nama`) dengan relasi `users.role_id -> roles.role_id` (diisi `RoleSeeder`).
- Pembatasan akses di **server** lewat middleware pada `routes/web.php`: `auth` (login), `account.verified` (akun aktif dan email terverifikasi), dan `role:USER` / `role:ADMIN` (`app/Http/Middleware/CheckRole.php`). Menyembunyikan tombol di tampilan bukan satu-satunya pembatas.
- Guest yang membuka halaman terproteksi **dialihkan ke /login**; pengguna dengan peran salah mendapat **403**.
- Pendaftar publik selalu menjadi USER; hanya admin yang dapat mengubah peran pengguna.

### Matriks hak akses
C = create, R = read, U = update, D = delete, tanda strip = tidak ada akses.

| Fitur | Guest | Role 2 (USER) | Role 1 (ADMIN) |
|---|---|---|---|
| **M1 Kategori Barang** | R (filter katalog) | R (pilih saat membuat listing) | C R U D |
| **M2 SafeZone** | R (tampil di detail barang) | R (pilih saat serah terima) | C R U D |
| **M3 Barang (Listing)** | R (yang AKTIF) | C R U D (miliknya) | R U D (moderasi) |
| **T1 Pemesanan (header-detail)** | - | C R (miliknya) | R (daftar semua transaksi) |
| **T2 Pengajuan Listing** | - | C R (miliknya) | R U (setujui / tolak) |
| **T3 Serah Terima & Pengecekan** | - | C U R (pihak pembeli / penjual terkait) | R (daftar) |
| **T4 Penawaran Tukar Tambah** | - | C R (pembeli), U (penjual menanggapi) | - |
| **T5 Pengembalian Sewa** | - | C R (penjual mengonfirmasi, penyewa melihat) | R (daftar) |
| Pembayaran & escrow (pendukung) | - | C R (miliknya) | R (daftar) |
| Penarikan dana (pendukung) | - | C R (miliknya) | R U (proses) |
| Voucher (pendukung) | - | R (dipakai di keranjang) | C R U D |
| Tiket bantuan (pendukung) | - | C R (miliknya) | R U (balas, ubah status) |
| Pengguna & peran | - | U (profil sendiri) | R U |
| **Laporan / rekap** | - | - | R |

## 4. Data Master (3)

Seluruhnya memakai **resource controller**, migration + seeder, validasi (Form Request), pencarian, dan pagination.

| Kode | Data master | Controller | Form Request | Relasi Eloquent |
|---|---|---|---|---|
| M1 | Kategori Barang | `Admin\KategoriController` | `KategoriRequest` | `Category hasMany Listing`, `belongsTo parent` |
| M2 | SafeZone | `Admin\SafezoneController` | `SafezoneRequest` | `Safezone hasMany Listing / Order / Handover` |
| M3 | Barang (Listing) | `ListingController` (pemilik), `Admin\ListingAdminController` (admin) | `ListingRequest` | `Listing belongsTo Category / Safezone / User(seller)`, `hasMany images / offers / orderItems` |

Ketiganya saling berelasi (M3 memiliki foreign key ke M1 dan M2). **Penghapusan master yang sudah dipakai dicegah dengan pesan yang jelas**, contoh: *"Kategori "Uji" tidak dapat dihapus karena dipakai oleh 3 barang."*

## 5. Transaksi (5)

| Kode | Transaksi | Pelaku (role) | Merujuk master (FK) | Perubahan data lain | Berkas utama |
|---|---|---|---|---|---|
| **T1** | **Pemesanan** (header `orders` + detail `order_items`) | USER pembeli | `order_items.listing_id`, `orders.safezone_id` | Stok barang berkurang, voucher terpakai; seluruhnya di `DB::transaction()` | `CheckoutService`, `KeranjangController` |
| **T2** | **Pengajuan Listing** (alur status dua role) | USER mengajukan, **ADMIN** menyetujui / menolak | `pengajuan_listing.listing_id` | Status listing berubah (DIAJUKAN, AKTIF / DITOLAK) | `PengajuanListingService`, `Admin\PengajuanController` |
| **T3** | **Serah Terima & Pengecekan** | USER pembeli dan penjual | `handovers.safezone_id` | Dana dilepas dari escrow ke saldo penjual, status order berubah, tiket otomatis bila sengketa | `PesananService::hasilPengecekan` |
| **T4** | **Penawaran Tukar Tambah** | USER pembeli menawar, USER penjual menanggapi | `trade_in_offers.listing_id` | Penawaran diterima menjadi potongan harga di T1 | `TukarTambahService`, `TawarController` |
| **T5** | **Pengembalian Sewa** | USER penjual | `rental_returns.listing_id` | Denda terlambat dan potongan kondisi dihitung, deposit dikembalikan ke saldo, listing kembali AKTIF | `PesananService::kembalikanSewa` |

Setiap transaksi mencatat **pelaku dan waktu** (`buyer_id` + `created_at`, `diajukan_oleh` + `ditinjau_oleh` + `ditinjau_at`, `dicek_oleh`, `dikonfirmasi_oleh`, dan sebagainya).
Alur dua role: **T2** (USER mengajukan, ADMIN menyetujui) dan penarikan dana (USER mengajukan, ADMIN memproses).

**Laporan dengan Query Builder** (`LaporanService`, halaman *Admin → Laporan*): rekap per jenis layanan, per kategori barang, penjual terbaik, dan nilai transaksi per bulan, memakai `join`, `joinSub`, `groupBy`, `COUNT`, `SUM`.

Fitur pendukung: pembayaran Virtual Account / QRIS dan escrow, dompet SirkulaPay, voucher, chat, tiket bantuan, notifikasi, ulasan.

### Alur status pesanan
```
MENUNGGU_PEMBAYARAN -> DIBAYAR (dana di escrow) -> MENUNGGU_SERAH_TERIMA -> DIPERIKSA -> SELESAI
Sewa : DIPERIKSA -> BERJALAN -> (barang kembali, T5) -> SELESAI
Cabang: DIBATALKAN (ditolak/dibatalkan/kedaluwarsa, dana refund), SENGKETA (barang tidak lolos)
```

## 6. ERD

![ERD SIRKULA](docs/erd.png)

Berkas: `docs/erd.png`, `docs/erd.svg` (vektor), dan `docs/erd.dot`. Dibuat langsung dari skema PostgreSQL (28 tabel, 55 foreign key). Versi Mermaid:

```mermaid
erDiagram
    users ||--o{ listings : "seller_id"
    categories ||--o{ listings : "category_id"
    safezones ||--o{ listings : "safezone_id"
    listings ||--o{ listing_images : "listing_id"
    listings ||--o{ trade_in_offers : "listing_id"
    users ||--o{ trade_in_offers : "buyer_id"
    listings ||--o{ pengajuan_listing : "listing_id"
    users ||--o{ pengajuan_listing : "diajukan_oleh"
    users ||--o{ pengajuan_listing : "ditinjau_oleh"
    users ||--o{ wallets : "user_id"
    users ||--o{ ewallet_accounts : "user_id"
    users ||--o{ withdrawals : "user_id"
    ewallet_accounts ||--o{ withdrawals : "ewallet_id"
    users ||--o{ withdrawals : "diproses_oleh"
    users ||--o{ notifications : "user_id"
    users ||--o{ carts : "user_id"
    carts ||--o{ cart_items : "cart_id"
    listings ||--o{ cart_items : "listing_id"
    trade_in_offers ||--o{ cart_items : "offer_id"
    users ||--o{ orders : "buyer_id"
    users ||--o{ orders : "seller_id"
    vouchers ||--o{ orders : "voucher_id"
    safezones ||--o{ orders : "safezone_id"
    orders ||--o{ order_items : "order_id"
    listings ||--o{ order_items : "listing_id"
    trade_in_offers ||--o{ order_items : "offer_id"
    vouchers ||--o{ voucher_usages : "voucher_id"
    users ||--o{ voucher_usages : "user_id"
    orders ||--o{ voucher_usages : "order_id"
    orders ||--o{ payments : "order_id"
    orders ||--o{ escrow : "order_id"
    payments ||--o{ escrow : "payment_id"
    orders ||--o{ handovers : "order_id"
    safezones ||--o{ handovers : "safezone_id"
    users ||--o{ handovers : "dicek_oleh"
    order_items ||--o{ rental_returns : "order_item_id"
    listings ||--o{ rental_returns : "listing_id"
    users ||--o{ rental_returns : "dikonfirmasi_oleh"
    wallets ||--o{ wallet_transactions : "wallet_id"
    orders ||--o{ wallet_transactions : "order_id"
    listings ||--o{ conversations : "listing_id"
    users ||--o{ conversations : "buyer_id"
    users ||--o{ conversations : "seller_id"
    conversations ||--o{ messages : "conversation_id"
    users ||--o{ messages : "sender_id"
    orders ||--o{ reviews : "order_id"
    users ||--o{ reviews : "reviewer_id"
    users ||--o{ reviews : "reviewee_id"
    users ||--o{ support_tickets : "user_id"
    orders ||--o{ support_tickets : "order_id"
    users ||--o{ support_tickets : "assigned_cs_id"
    support_tickets ||--o{ ticket_replies : "ticket_id"
    users ||--o{ ticket_replies : "user_id"
    roles ||--o{ users : "role_id"
    categories ||--o{ categories : "parent_id"
```

## 7. Instalasi dan Menjalankan

Prasyarat: PHP 8.4+, Composer, PostgreSQL 14+ (ekstensi `pdo_pgsql`).

```bash
composer install
cp .env.example .env
php artisan key:generate

# buat database di PostgreSQL, lalu sesuaikan DB_* di .env
createdb -U postgres sirkula          # atau lewat pgAdmin

php artisan migrate:fresh --seed      # membuat 28 tabel + data awal
php artisan serve                     # buka http://127.0.0.1:8000
```

Isi `MAIL_*` di `.env` agar kode OTP registrasi terkirim; untuk demo cukup `MAIL_MAILER=log` (kode OTP tertulis di `storage/logs/laravel.log`).
Pekerjaan berkala (tagihan kedaluwarsa, penawaran basi, sewa terlambat): `php artisan schedule:work`.

**Docker (opsional, nilai tambah):** `docker compose up --build`, lalu buka http://localhost:8000. Database PostgreSQL dan data seeder dibuat otomatis.

**Pengujian otomatis** (33 tes: RBAC, 3 data master, 5 transaksi, laporan, render halaman):
```bash
createdb -U postgres sirkula_test
php artisan test
```

## 8. Akun Seeder

Semua kata sandi: `password123`.

| Email | Peran | Keterangan |
|---|---|---|
| `admin@sirkula.test` | ADMIN (Role 1) | Pengelola utama |
| `admin2@sirkula.test` | ADMIN (Role 1) | Sirkula Care (membalas tiket) |
| `rayhaan@sirkula.test` | USER (Role 2) | Penjual iPad, Keychron |
| `dimas@sirkula.test` | USER (Role 2) | Penjual tukar tambah (iPhone, Sony) |
| `annisa@sirkula.test` | USER (Role 2) | Penjual sewa kamera; punya pengajuan listing yang menunggu admin |
| `gilang@sirkula.test` | USER (Role 2) | Penyewa / penjual tenda; pesanan menunggu ditanggapi; penarikan menunggu admin |
| `sarah@sirkula.test` | USER (Role 2) | Penjual buku; pesanan belum dibayar |

Data demo: 10 kategori, 9 SafeZone, 12 barang, 3 voucher (`SIRKULA10`, `TRADEIN-BERKAH50K`, `SEWAHEMAT`), 4 pesanan dalam berbagai status, 1 pengajuan menunggu, 1 pengajuan ditolak, 1 penarikan menunggu, dan 1 tiket.

## 9. Struktur Penting

```
app/Http/Controllers/        controller tipis (validasi, otorisasi, memanggil service)
app/Http/Controllers/Admin/  data master M1, M2, sisi admin M3, pengajuan, penarikan, laporan
app/Http/Requests/           Form Request: Kategori, Safezone, Listing, Register, Login, Otp
app/Http/Middleware/         CheckRole (RBAC), AccountVerifiedMiddleware
app/Services/                logika bisnis + DB::transaction (Checkout, Pesanan, Dompet, ...)
app/Models/                  Eloquent + relasi + event (nomor tiket, notifikasi chat, dompet)
app/Support/Hitung.php       rumus: durasi sewa, biaya layanan, voucher, denda
database/migrations/         28 tabel (PK, FK, enum) | database/seeders/  RoleSeeder, SirkulaSeeder
routes/web.php               pemetaan Guest / USER / ADMIN dengan middleware
tests/Feature/               RbacTest, MasterDataTest, TransaksiTest, PengajuanListingTest, HalamanDanLaporanTest
docs/                        ERD (png, svg, dot, mmd)
```

Ketentuan teknis yang dipenuhi: primary key dan foreign key lewat migration; `$fillable` pada setiap model; kata sandi disimpan sebagai hash bcrypt (cast `hashed`); seluruh formulir memakai `@csrf`; validasi di sisi server; tampilan memakai layout Blade (`@extends('layouts.app')`).

Dokumen `tutorial.md` menjelaskan logika dan kode proyek secara rinci.
