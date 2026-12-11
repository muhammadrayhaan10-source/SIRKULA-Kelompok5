<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DompetController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TawarController;
use App\Http\Controllers\TiketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RBAC SIRKULA
|--------------------------------------------------------------------------
| Guest   : katalog & detail barang & profil penjual (baca saja), login, registrasi
| Role 2  : USER  - pembeli sekaligus penjual (keranjang, pesanan, listing, dompet, chat)
| Role 1  : ADMIN - pengelola (data master, moderasi, penarikan, laporan, tiket)
| Pembatasan dilakukan di server lewat middleware: auth, account.verified, role:<KODE>.
*/

// ---------- Guest (publik, baca saja) ----------
Route::redirect('/', '/katalog');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{id}', [KatalogController::class, 'show'])->whereNumber('id')->name('katalog.show');
Route::get('/penjual/{id}', [ProfilController::class, 'penjual'])->whereNumber('id')->name('profil.penjual');

// ---------- Autentikasi ----------
Route::get('/register', [UserController::class, 'register'])->name('register');
Route::post('/register', [UserController::class, 'storeRegister'])->name('register.store');
Route::get('/login', [UserController::class, 'login'])->name('login');
Route::post('/login', [UserController::class, 'LoginStore'])->name('login.store')->middleware('throttle:5,1');

Route::get('/otp/{id}', [UserController::class, 'viewOtp'])->name('otp');
Route::get('/otp/{id}/resend', [UserController::class, 'resendOtp'])->name('otp.resend')->middleware('throttle:3,1');
Route::post('/otp/{id}', [UserController::class, 'validateOtp'])->name('otp.verify')->middleware('throttle:5,1');

Route::middleware('auth')->group(function () {
    Route::post('logout', [UserController::class, 'logout'])->name('logout');

    Route::middleware(['account.verified'])->group(function () {

        // ---------- Semua pengguna yang login (Role 1 & Role 2) ----------
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profil', [ProfilController::class, 'saya'])->name('profil.saya');
        Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

        // Tiket bantuan (pengguna: milik sendiri; admin: semua)
        Route::get('/tiket', [TiketController::class, 'index'])->name('tiket.index');
        Route::post('/tiket', [TiketController::class, 'store'])->name('tiket.store');
        Route::get('/tiket/{id}', [TiketController::class, 'show'])->whereNumber('id')->name('tiket.show');
        Route::post('/tiket/{id}/balas', [TiketController::class, 'balas'])->whereNumber('id')->name('tiket.balas');
        Route::patch('/tiket/{id}/status', [TiketController::class, 'status'])->whereNumber('id')->name('tiket.status');

        // ---------- Role 2: USER ----------
        Route::middleware(['role:USER'])->group(function () {
            // Tukar tambah
            Route::post('/katalog/{id}/tawar', [TawarController::class, 'store'])->whereNumber('id')->name('tawar.store');
            Route::post('/tawaran/{id}/tanggapi', [TawarController::class, 'tanggapi'])->whereNumber('id')->name('tawar.tanggapi');
            Route::post('/tawaran/{id}/batal', [TawarController::class, 'batal'])->whereNumber('id')->name('tawar.batal');

            // Keranjang & checkout (T1)
            Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
            Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
            Route::delete('/keranjang/{id}', [KeranjangController::class, 'destroy'])->whereNumber('id')->name('keranjang.destroy');
            Route::post('/keranjang/checkout', [KeranjangController::class, 'checkout'])->name('keranjang.checkout');
            Route::post('/katalog/{id}/checkout', [KeranjangController::class, 'checkoutLangsung'])->whereNumber('id')->name('katalog.checkout');

            // Pesanan / riwayat transaksi (pembayaran, T3 serah terima & pengecekan, T5 pengembalian sewa)
            Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
            Route::get('/pesanan/{id}', [PesananController::class, 'show'])->whereNumber('id')->name('pesanan.show');
            Route::get('/pesanan/{id}/bayar', [PesananController::class, 'bayar'])->whereNumber('id')->name('pesanan.bayar');
            Route::post('/pesanan/{id}/bayar', [PesananController::class, 'buatPembayaran'])->whereNumber('id')->name('pesanan.bayar.store');
            Route::post('/pembayaran/{id}/simulasi', [PesananController::class, 'simulasi'])->whereNumber('id')->name('pembayaran.simulasi');
            Route::post('/pesanan/{id}/batal', [PesananController::class, 'batal'])->whereNumber('id')->name('pesanan.batal');
            Route::post('/pesanan/{id}/respon', [PesananController::class, 'respon'])->whereNumber('id')->name('pesanan.respon');
            Route::post('/pesanan/{id}/serah-terima', [PesananController::class, 'serahTerima'])->whereNumber('id')->name('pesanan.serah');
            Route::post('/pesanan/{id}/cek', [PesananController::class, 'cek'])->whereNumber('id')->name('pesanan.cek');
            Route::post('/pesanan/{id}/kembali', [PesananController::class, 'kembali'])->whereNumber('id')->name('pesanan.kembali');
            Route::post('/pesanan/{id}/ulasan', [PesananController::class, 'ulasan'])->whereNumber('id')->name('pesanan.ulasan');

            // Data master Barang (listing saya): resource controller + aksi tambahan
            Route::resource('listing-saya', ListingController::class)->names('listing')->parameters(['listing-saya' => 'id'])->where(['id' => '[0-9]+']);
            Route::post('/listing-saya/{id}/ajukan', [ListingController::class, 'ajukan'])->whereNumber('id')->name('listing.ajukan');
            Route::patch('/listing-saya/{id}/status', [ListingController::class, 'status'])->whereNumber('id')->name('listing.status');

            // Dompet SirkulaPay
            Route::get('/dompet', [DompetController::class, 'index'])->name('dompet.index');
            Route::post('/dompet/rekening', [DompetController::class, 'rekeningStore'])->name('rekening.store');
            Route::delete('/dompet/rekening/{id}', [DompetController::class, 'rekeningDestroy'])->whereNumber('id')->name('rekening.destroy');
            Route::post('/dompet/tarik', [DompetController::class, 'tarik'])->name('dompet.tarik');
            Route::post('/dompet/tarik/{id}/batal', [DompetController::class, 'batalTarik'])->whereNumber('id')->name('dompet.tarik.batal');

            // Ruang diskusi
            Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
            Route::post('/chat/mulai/{listing}', [ChatController::class, 'mulai'])->whereNumber('listing')->name('chat.mulai');
            Route::get('/chat/{id}', [ChatController::class, 'show'])->whereNumber('id')->name('chat.show');
            Route::post('/chat/{id}', [ChatController::class, 'kirim'])->whereNumber('id')->name('chat.kirim');
        });

        // ---------- Role 1: ADMIN ----------
        Route::middleware(['role:ADMIN'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/user', [UserController::class, 'index'])->name('user.index');
            Route::put('/user/{id}', [UserController::class, 'update'])->whereNumber('id')->name('user.update');

            // Data master M1 & M2 (resource controller)
            Route::resource('kategori', Admin\KategoriController::class)->except('show')->parameters(['kategori' => 'id'])->where(['id' => '[0-9]+']);
            Route::resource('safezone', Admin\SafezoneController::class)->except('show')->parameters(['safezone' => 'id'])->where(['id' => '[0-9]+']);
            Route::resource('voucher', Admin\VoucherController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['voucher' => 'id']);

            // Data master M3 (sisi admin): moderasi & hapus
            Route::get('/listing', [Admin\ListingAdminController::class, 'index'])->name('listing.index');
            Route::patch('/listing/{id}/status', [Admin\ListingAdminController::class, 'status'])->whereNumber('id')->name('listing.status');
            Route::delete('/listing/{id}', [Admin\ListingAdminController::class, 'destroy'])->whereNumber('id')->name('listing.destroy');

            // Transaksi T2: peninjauan pengajuan listing
            Route::get('/pengajuan', [Admin\PengajuanController::class, 'index'])->name('pengajuan.index');
            Route::post('/pengajuan/{id}', [Admin\PengajuanController::class, 'tinjau'])->whereNumber('id')->name('pengajuan.tinjau');

            Route::get('/pesanan', [Admin\PesananAdminController::class, 'index'])->name('pesanan.index');
            Route::get('/penarikan', [Admin\PenarikanAdminController::class, 'index'])->name('penarikan.index');
            Route::post('/penarikan/{id}', [Admin\PenarikanAdminController::class, 'proses'])->whereNumber('id')->name('penarikan.proses');

            Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan.index');
        });
    });
});
