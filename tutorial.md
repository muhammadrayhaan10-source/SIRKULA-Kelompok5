# Tutorial SIRKULA: Logika Proyek dan Penjelasan Kode

Dokumen ini menjelaskan cara kerja proyek **SIRKULA** versi UAS (Laravel + **PostgreSQL**): arsitektur, RBAC, skema database, tiga data master, lima transaksi, laporan Query Builder, lapisan service, alur fitur, contoh perhitungan, dan pengujian. Semua potongan kode diambil langsung dari berkas proyek.

## Daftar Isi
1. [Arsitektur dan Prinsip Desain](#1-arsitektur-dan-prinsip-desain)
2. [Struktur Folder](#2-struktur-folder)
3. [Skema Database (PostgreSQL)](#3-skema-database-postgresql)
4. [RBAC: Guest, Role 1, Role 2](#4-rbac-guest-role-1-role-2)
5. [Data Master (3)](#5-data-master-3)
6. [Rumus Bisnis: `Hitung`](#6-rumus-bisnis-hitung)
7. [Lima Transaksi](#7-lima-transaksi)
8. [Layanan Pendukung: Pembayaran, Dompet, Tiket, Chat](#8-layanan-pendukung-pembayaran-dompet-tiket-chat)
9. [Laporan dengan Query Builder](#9-laporan-dengan-query-builder)
10. [Controller, Request, dan Routing](#10-controller-request-dan-routing)
11. [Tampilan Blade](#11-tampilan-blade)
12. [Contoh Perhitungan Lengkap](#12-contoh-perhitungan-lengkap)
13. [Pengujian](#13-pengujian)
14. [Troubleshooting dan Panduan Pengembangan](#14-troubleshooting-dan-panduan-pengembangan)

---

## 1. Arsitektur dan Prinsip Desain

```
Browser -> Route -> Middleware (auth, account.verified, role) -> Controller (tipis)
                                                                     |
                     validasi (Form Request / validate)              v
                                                         Service (DB::transaction)
                                                                     |
                                         Eloquent Model (relasi, accessor, event) / Query Builder
                                                                     |
                                                                PostgreSQL
```

| Lapisan | Tanggung jawab | Contoh |
|---|---|---|
| **Route + Middleware** | Siapa boleh mengakses (RBAC di server) | `role:ADMIN`, `auth`, `account.verified` |
| **Controller** | Validasi input, ambil pengguna login, panggil service, pilih tampilan | `KeranjangController@checkout` |
| **Form Request** | Aturan validasi dan pesan kesalahan berbahasa Indonesia | `KategoriRequest`, `ListingRequest` |
| **Service** | **Aturan bisnis** dan operasi multi-tabel dalam `DB::transaction()` | `CheckoutService`, `PesananService` |
| **Model** | Struktur tabel, `$fillable`, relasi, accessor tampilan, event (nomor tiket, notifikasi) | `Order`, `Listing`, `SupportTicket` |
| **Query Builder** | Laporan agregat dengan join dan groupBy | `LaporanService` |

Dua prinsip yang dipegang di seluruh kode:

1. **Pelanggaran aturan bisnis = `BisnisException`.** Service melempar exception berpesan Indonesia (stok habis, saldo kurang, status salah). `Controller::aksi()` menangkapnya, membatalkan seluruh transaksi database (rollback), dan menampilkan pesan itu ke pengguna.
2. **Otorisasi juga ada di query.** Service selalu menerima `User` yang login dan memfilter data dengan ID-nya (`->where('seller_id', $penjual->user_id)`), sehingga pelaku yang salah mendapat "tidak ditemukan" walau mengirim ID pesanan orang lain.

---

## 2. Struktur Folder

```
app/
  Exceptions/BisnisException.php
  Http/
    Controllers/                 # Katalog, Listing, Keranjang, Pesanan, Dompet, Tawar, Chat, Tiket, Profil, Dashboard, User
    Controllers/Admin/           # Kategori, Safezone, Voucher, ListingAdmin, Pengajuan, PesananAdmin, PenarikanAdmin, Laporan
    Middleware/                  # CheckRole (RBAC), AccountVerifiedMiddleware
    Requests/                    # KategoriRequest, SafezoneRequest, ListingRequest, RegisterRequest, LoginRequest, ValidateOtpRequest
  Models/                        # 28 model tabel (+ Role)
  Services/                      # CheckoutService, KeranjangService, PesananService, DompetService,
                                 # TukarTambahService, PengajuanListingService, KedaluwarsaService, LaporanService
  Support/Hitung.php, Fmt.php    # rumus bisnis, format tampilan
database/migrations/             # roles, users, 5 migration modul
database/seeders/                # RoleSeeder, SirkulaSeeder
resources/views/                 # Blade (layouts, katalog, keranjang, pesanan, listing, dompet, chat, tiket, admin, dashboard)
routes/web.php, routes/console.php
tests/Feature/                   # RbacTest, MasterDataTest, TransaksiTest, PengajuanListingTest, HalamanDanLaporanTest
docs/                            # ERD
```

---

## 3. Skema Database (PostgreSQL)

Skema dibuat lewat migration (primary key dan foreign key eksplisit) dan mengikuti PDM pada dokumen UTS. Total **28 tabel aplikasi** dengan 55 foreign key; ERD ada di `docs/erd.png`.

| Modul | Migration | Tabel |
|---|---|---|
| RBAC | `0001_01_01_000000_create_roles_table`, `..._000003_create_users_table` | `roles`, `users` |
| Katalog (master) | `2026_11_11_000001` | `categories`, `safezones`, `listings`, `listing_images`, `trade_in_offers`, `pengajuan_listing` |
| Dompet | `2026_11_11_000002` | `wallets`, `ewallet_accounts`, `withdrawals`, `notifications` |
| Keranjang & promo | `2026_11_11_000003` | `carts`, `cart_items`, `vouchers` |
| Transaksi | `2026_11_11_000004` | `orders`, `order_items`, `voucher_usages`, `payments`, `escrow`, `handovers`, `rental_returns`, `wallet_transactions` |
| Komunikasi | `2026_11_11_000005` | `conversations`, `messages`, `reviews`, `support_tickets`, `ticket_replies` |

### 3.1 `users` dan `roles`

```php
Schema::create('roles', function (Blueprint $table) {
    $table->integer('role_id', true);
    $table->string('kode', 20)->unique();   // ADMIN | USER
    $table->string('nama', 50);
    $table->string('deskripsi', 255)->nullable();
});

Schema::create('users', function (Blueprint $table) {
    $table->integer('user_id', true);
    $table->string('email', 150)->unique();
    $table->string('nama', 100);
    $table->string('no_whatsapp', 20)->unique();
    $table->string('password_hash', 255);
    $table->integer('role_id');                         // FK ke roles
    ...
    $table->foreign('role_id')->references('role_id')->on('roles');
});
```

PDM memakai `user_id` dan `password_hash` (bukan `id` / `password`). Model `User` menjembatani keduanya (bagian 4.1).

### 3.2 Pola tabel yang dipakai berulang

- **Enum** (`tipe_layanan`, `status`, dst.) memakai `$table->enum(...)`. Pada PostgreSQL Laravel membuatnya sebagai `varchar` dengan *check constraint*, sehingga nilai di luar daftar ditolak database.
- **Waktu kejadian:** `created_at` memakai `useCurrent()` (default `CURRENT_TIMESTAMP`) pada tabel transaksi.
- **Pelaku:** kolom seperti `buyer_id`, `diajukan_oleh`, `ditinjau_oleh`, `dicek_oleh`, `dikonfirmasi_oleh`, `diproses_oleh` merujuk `users`.
- **Foreign key ke master** pada tiap transaksi: `order_items.listing_id`, `orders.safezone_id`, `pengajuan_listing.listing_id`, `handovers.safezone_id`, `trade_in_offers.listing_id`, `rental_returns.listing_id`.

### 3.3 Tabel `listings`: satu tabel untuk tiga layanan

```php
$table->enum('tipe_layanan', ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA']);
$table->decimal('harga', 15, 2)->default(0);               // preloved & tukar tambah
$table->decimal('harga_sewa_per_hari', 15, 2)->nullable();  // khusus sewa
$table->decimal('deposit_sewa', 15, 2)->nullable();
$table->integer('stok')->default(1);
$table->enum('status', ['DRAFT', 'DIAJUKAN', 'AKTIF', 'TERJUAL', 'DISEWA', 'NONAKTIF', 'DITOLAK'])->default('DRAFT');
```

Aturan "sewa wajib tarif, selain sewa wajib harga" ditegakkan `ListingRequest` (bagian 5.3). Kolom `spesifikasi` bertipe `json` dan di model dicast ke `array`.

### 3.4 Alur status pesanan

```
MENUNGGU_PEMBAYARAN --bayar--> DIBAYAR --penjual terima--> MENUNGGU_SERAH_TERIMA --keduanya hadir--> DIPERIKSA
      |                           |                                                                  |        |
      +--batal/kedaluwarsa--+     +--tolak/batal--+                                              lolos     tidak lolos
                            v                     v                                         non-sewa|sewa      v
                        DIBATALKAN <--------------+                                         SELESAI | BERJALAN  SENGKETA (+ tiket)
                  (stok & voucher kembali, dana refund)                                              +--T5 barang kembali--> SELESAI
```

### 3.5 Pembagian dana

```
dasar       = subtotal - potongan_tukar_tambah
total_bayar = dasar - diskon_voucher + biaya_layanan + total_deposit
escrow.jumlah_ditahan  = total_bayar - total_deposit
escrow.deposit_ditahan = total_deposit
pendapatan penjual     = subtotal - potongan_tukar_tambah   (biaya layanan = pendapatan platform, diskon voucher ditanggung platform)
```

---

## 4. RBAC: Guest, Role 1, Role 2

Tiga tingkat akses: **Guest** (belum login), **Role 1 = ADMIN** (pengelola), **Role 2 = USER** (pembeli sekaligus penjual). Peran disimpan di tabel `roles` dan dirujuk `users.role_id`, bukan ditulis tetap di tampilan.

### 4.1 Model `User` dan autentikasi

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['email', 'nama', 'no_whatsapp', 'password_hash', 'role_id', 'foto_profil', 'kota', 'status_akun'])]
#[Hidden(['password_hash', 'remember_token'])]
class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    // nilai bawaan sama dengan default kolom di database agar model baru langsung konsisten
    protected $attributes = ['status_akun' => 'AKTIF', 'rating_rata' => 0, 'jumlah_ulasan' => 0];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
            'rating_rata' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // akun baru otomatis punya dompet (saldo 0) dan keranjang
        static::created(function (User $u) {
            Wallet::create(['user_id' => $u->user_id, 'saldo' => 0]);
            Cart::create(['user_id' => $u->user_id]);
        });
    }

    // Laravel membaca kata sandi dari kolom password_hash (sesuai PDM)
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function role() { return $this->belongsTo(Role::class, 'role_id', 'role_id'); }
    public function wallet() { return $this->hasOne(Wallet::class, 'user_id', 'user_id'); }
    public function cart() { return $this->hasOne(Cart::class, 'user_id', 'user_id'); }
    public function listings() { return $this->hasMany(Listing::class, 'seller_id', 'user_id'); }
    public function ewalletAccounts() { return $this->hasMany(EwalletAccount::class, 'user_id', 'user_id'); }

    /** Kode peran (ADMIN / USER) dari tabel roles. */
    public function kodeRole(): string
    {
        return $this->role->kode;
    }

    public function isAdmin(): bool { return $this->kodeRole() === 'ADMIN'; }
    public function isUser(): bool { return $this->kodeRole() === 'USER'; }

    // Halaman tujuan setelah login
    public function homeRoute(): string
    {
        return 'dashboard';
    }

    // ---- accessor ringkas untuk halaman profil / admin ----
    public function getSaldoAttribute(): float { return (float) ($this->wallet?->saldo ?? 0); }
    public function getListingAktifAttribute(): int { return $this->listings()->where('status', 'AKTIF')->count(); }
    public function getTransaksiSelesaiAttribute(): int
    {
        return Order::where('status', 'SELESAI')->where(fn ($w) => $w->where('buyer_id', $this->user_id)->orWhere('seller_id', $this->user_id))->count();
    }
}
```

- `getAuthPasswordName()` dan `$primaryKey` membuat autentikasi bawaan Laravel bekerja dengan kolom `password_hash` dan `user_id`.
- Cast `'password_hash' => 'hashed'` meng-hash bcrypt nilai yang diisi (`User::create(['password_hash' => 'rahasia123'])`).
- Event `static::created` menggantikan trigger database: akun baru otomatis punya dompet dan keranjang.
- `kodeRole()` membaca `roles.kode`; `isAdmin()` dan `isUser()` dipakai middleware dan Blade.

### 4.2 Middleware `CheckRole`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * RBAC sisi server. Pemakaian di route: ->middleware('role:ADMIN') atau ->middleware('role:USER').
     * Guest dialihkan ke halaman login; pengguna dengan peran lain mendapat 403.
     * Peran dibaca dari tabel roles melalui relasi users.role_id.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('warning', 'Silakan login terlebih dahulu.');
        }

        if (in_array(Auth::user()->kodeRole(), $roles, true)) {
            return $next($request);
        }

        abort(403, 'Maaf, Anda tidak memiliki hak akses ke halaman ini.');
    }
}
```

Guest dialihkan ke `/login`; peran yang salah mendapat **403**. Middleware kedua memastikan akun aktif dan email terverifikasi:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccountVerifiedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status_akun !== 'AKTIF') {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->with('error', 'Akun Anda sedang ditangguhkan. Hubungi CS Sirkula.');
        }

        if ($user?->email_verified_at) {
            return $next($request);
        }

        return redirect()->route('login')->with('warning', 'Akun Anda belum terverifikasi');
    }
}
```

### 4.3 Peta route

```php
// Guest (publik, baca saja)
Route::redirect('/', '/katalog');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{id}', [KatalogController::class, 'show'])->whereNumber('id')->name('katalog.show');
Route::get('/penjual/{id}', [ProfilController::class, 'penjual'])->whereNumber('id')->name('profil.penjual');
// login, registrasi, OTP ...

Route::middleware('auth')->group(function () {
    Route::middleware(['account.verified'])->group(function () {
        Route::get('/dashboard', ...);              // semua role, isi berbeda per role
        Route::middleware(['role:USER'])->group(function () { /* keranjang, pesanan, listing-saya, dompet, chat, tawar */ });
        Route::middleware(['role:ADMIN'])->prefix('admin')->name('admin.')->group(function () { /* master, pengajuan, laporan */ });
    });
});
```

Dampaknya: Guest ke `/keranjang` atau `/admin/user` dialihkan ke login; USER ke `/admin/*` mendapat 403; ADMIN ke `/keranjang` mendapat 403. Pengujian lengkap ada di `RbacTest`.

### 4.4 Registrasi dan login

```php
public function storeRegister(RegisterRequest $request)
{
    $payload = $request->validated();
    $user = User::create([
        'nama' => $payload['nama'],
        'email' => $payload['email'],
        'no_whatsapp' => $this->normalisasiWa($payload['no_whatsapp']),
        'kota' => $payload['kota'],
        'password_hash' => $payload['password'],   // di-hash otomatis oleh cast 'hashed'
        'role_id' => Role::where('kode', 'USER')->value('role_id'),   // pendaftar baru selalu Role 2 (USER)
    ]);
    if ($response = $this->sendOtpVerification($user->user_id)) {
        return $response;
    }
    return redirect('/otp/' . $user->user_id)->with('success', 'Akun dibuat. Cek email Anda untuk kode OTP verifikasi.');
}
```

```php
public function LoginStore(LoginRequest $request)
{
    $payload = $request->validated();
    $user = User::where('email', $payload['email'])->first();

    if (!$user || !Hash::check($payload['password'], $user->password_hash)) {
        return redirect()->back()->withInput($request->only('email'))->with('error', 'Email atau kata sandi salah.');
    }

    if ($user->status_akun !== 'AKTIF') {
        return redirect()->back()->with('error', 'Akun Anda sedang ditangguhkan. Hubungi CS Sirkula.');
    }

    if ($user->email_verified_at == null) {
        $this->sendOtpVerification($user->user_id);
        return redirect()->route('otp', ['id' => $user->user_id])->with('warning', 'Silakan verifikasi email Anda terlebih dahulu.');
    }

    Auth::login($user, $request->boolean('remember'));
    request()->session()->regenerate();
    return redirect()->route($user->homeRoute())->with('success', 'Selamat datang di SIRKULA!');
}
```

Pendaftar publik selalu mendapat `role_id` USER; hanya admin yang dapat mengubah peran lewat `Admin > Pengguna`. Login dibatasi `throttle:5,1`.

---

## 5. Data Master (3)

| Kode | Master | Controller (resource) | Form Request | Penghapusan dicegah bila |
|---|---|---|---|---|
| M1 | Kategori Barang | `Admin\KategoriController` | `KategoriRequest` | dipakai barang atau punya sub-kategori |
| M2 | SafeZone | `Admin\SafezoneController` | `SafezoneRequest` | dipakai barang, pesanan, atau serah terima |
| M3 | Barang (Listing) | `ListingController` (pemilik) + `Admin\ListingAdminController` | `ListingRequest` | punya riwayat transaksi |

### 5.1 Relasi Eloquent

```php
// Category.php
public function listings() { return $this->hasMany(Listing::class, 'category_id', 'category_id'); }
public function parent() { return $this->belongsTo(self::class, 'parent_id', 'category_id'); }
// Safezone.php
public function listings() { return $this->hasMany(Listing::class, 'safezone_id', 'safezone_id'); }
// Listing.php
public function seller() { return $this->belongsTo(User::class, 'seller_id', 'user_id'); }
public function category() { return $this->belongsTo(Category::class, 'category_id', 'category_id'); }
public function safezone() { return $this->belongsTo(Safezone::class, 'safezone_id', 'safezone_id'); }
public function images() { return $this->hasMany(ListingImage::class, 'listing_id', 'listing_id')->orderByDesc('is_utama')->orderBy('urutan'); }
```

`Listing` juga punya *accessor* (`harga_tampil`, `nama_penjual`, `gambar_utama`, ...) agar Blade cukup menulis `$l->nama_penjual`; scope `Listing::katalog()` meng-*eager load* relasinya untuk mencegah N+1 query.

### 5.2 Resource controller M1 Kategori (CRUD + pencarian + pagination + proteksi hapus)

```php
public function index(Request $request)
{
    $q = trim((string) $request->query('q', ''));
    $kategori = Category::withCount('listings')->with('parent')
        ->when($q !== '', fn ($w) => $w->where('nama_kategori', 'ilike', "%{$q}%"))
        ->orderBy('nama_kategori')->paginate(8)->withQueryString();

    return view('admin.kategori.index', compact('kategori', 'q'));
}
```

```php
public function destroy(int $id)
{
    $kategori = Category::withCount('listings')->findOrFail($id);

    if ($kategori->listings_count > 0) {
        return back()->with('error', "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena dipakai oleh {$kategori->listings_count} barang.");
    }
    if (Category::where('parent_id', $id)->exists()) {
        return back()->with('error', "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena masih memiliki sub-kategori.");
    }

    $kategori->delete();

    return redirect()->route('admin.kategori.index')->with('success', 'Kategori dihapus.');
}
```

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // pembatasan akses dilakukan middleware role:ADMIN pada route
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('categories', 'nama_kategori')->ignore($id, 'category_id')],
            'parent_id' => ['nullable', 'integer', 'exists:categories,category_id', Rule::notIn([$id])],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori sudah dipakai, gunakan nama lain.',
            'parent_id.not_in' => 'Kategori tidak boleh menjadi induk dirinya sendiri.',
        ];
    }
}
```

- Pencarian memakai `ilike` (tidak peka huruf besar-kecil pada PostgreSQL), `paginate(8)->withQueryString()` menjaga kata kunci antar halaman.
- `withCount('listings')` menghitung pemakaian tanpa memuat semua barang.
- `Rule::unique(...)->ignore($id, 'category_id')` mengizinkan nama yang sama saat mengubah data sendiri; `Rule::notIn([$id])` mencegah kategori menjadi induk dirinya.

### 5.3 M2 SafeZone

```php
public function destroy(int $id)
{
    $z = Safezone::withCount(['listings', 'orders', 'handovers'])->findOrFail($id);

    if ($z->listings_count + $z->orders_count + $z->handovers_count > 0) {
        return back()->with('error', "SafeZone \"{$z->nama_lokasi}\" tidak dapat dihapus karena sudah dipakai ({$z->listings_count} barang, {$z->orders_count} pesanan, {$z->handovers_count} serah terima). Cabut verifikasinya bila tidak ingin dipakai lagi.");
    }

    $z->delete();

    return redirect()->route('admin.safezone.index')->with('success', 'SafeZone dihapus.');
}
```

Serah terima hanya boleh di SafeZone dengan `is_verified = true`; pengecekannya ada di `PesananService::respon` dan `CheckoutService`.

### 5.4 M3 Barang: validasi bersyarat, draft, dan pengajuan

```php
<?php

namespace App\Http\Requests;

use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // pada update, jenis layanan dikunci mengikuti data lama; pada tambah baru mengikuti input
        $tipe = $this->route('id')
            ? Listing::where('listing_id', $this->route('id'))->value('tipe_layanan')
            : $this->input('tipe_layanan');

        $rules = [
            'tipe_layanan' => ($this->route('id') ? 'sometimes' : 'required') . '|in:PRELOVED,TUKAR_TAMBAH,SEWA',
            'judul' => 'required|string|max:200',
            'category_id' => 'required|integer|exists:categories,category_id',
            'deskripsi' => 'nullable|string|max:3000',
            'kondisi' => 'required|in:SEPERTI_BARU,BAIK,CUKUP,PERLU_PERBAIKAN',
            'merek' => 'nullable|string|max:100',
            'safezone_id' => 'nullable|integer|exists:safezones,safezone_id',
            'stok' => 'required|integer|min:1|max:999',
            'aksi_simpan' => 'required|in:DRAFT,AJUKAN',
            'spesifikasi_teks' => 'nullable|string|max:2000',
            'foto' => 'nullable|array|max:5',
            'foto.*' => 'image|max:4096',
        ];

        if ($tipe === 'SEWA') {
            $rules += [
                'harga_sewa_per_hari' => 'required|numeric|min:1000|max:999999999',
                'deposit_sewa' => 'required|numeric|min:0|max:999999999',
                'min_durasi_hari' => 'nullable|integer|min:1|max:365',
                'max_durasi_hari' => 'nullable|integer|min:1|max:365|gte:min_durasi_hari',
            ];
        } else {
            $rules += ['harga' => 'required|numeric|min:1000|max:999999999'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul barang wajib diisi.',
            'category_id.required' => 'Pilih kategori barang.',
            'harga.required' => 'Harga barang wajib diisi.',
            'harga.min' => 'Harga minimal Rp1.000.',
            'harga_sewa_per_hari.required' => 'Tarif sewa per hari wajib diisi untuk barang sewa.',
            'deposit_sewa.required' => 'Deposit sewa wajib diisi (isi 0 bila bebas deposit).',
            'max_durasi_hari.gte' => 'Durasi maksimal tidak boleh lebih kecil dari durasi minimal.',
            'foto.*.image' => 'Berkas foto harus berupa gambar.',
        ];
    }
}
```

```php
public function store(ListingRequest $request)
{
    $v = $request->validated();
    $data = $this->olahData($request, $v['tipe_layanan']);
    $data['seller_id'] = $request->user()->user_id;
    $data['status'] = 'DRAFT';

    $listing = null;
    $res = $this->aksi(function () use ($data, $request, $v, &$listing) {
        $listing = Listing::create($data);
        $this->simpanFoto($request, $listing);
        if ($v['aksi_simpan'] === 'AJUKAN') {
            $this->pengajuan->ajukan($request->user(), $listing->listing_id);
        }
    }, 'Listing disimpan.');

    if (!$listing || !$listing->exists) {
        return $res;
    }

    return redirect()->route('listing.index', ['tab' => $data['tipe_layanan']])
        ->with('success', $v['aksi_simpan'] === 'AJUKAN' ? 'Listing disimpan dan diajukan ke admin untuk ditinjau.' : 'Listing disimpan sebagai draft.');
}
```

```php
public function destroy(Request $request, int $id)
{
    $listing = Listing::where('seller_id', $request->user()->user_id)->findOrFail($id);

    if ($listing->orderItems()->exists()) {
        return back()->with('error', 'Listing "' . $listing->judul . '" sudah punya riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.');
    }
    if (in_array($listing->status, ['DIAJUKAN'], true)) {
        return back()->with('error', 'Listing sedang diajukan ke admin dan tidak dapat dihapus.');
    }

    $listing->delete();

    return back()->with('success', 'Listing dihapus.');
}
```

Listing baru berstatus **DRAFT**. Pemilik memilih "Ajukan ke admin" (transaksi T2) sebelum tampil di katalog. Pada update, jenis layanan dikunci: `ListingRequest` membaca `route('id')` untuk menentukan aturan harga yang berlaku.

---

## 6. Rumus Bisnis: `Hitung`

```php
<?php

namespace App\Support;

use App\Models\OrderItem;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Rumus bisnis SIRKULA (durasi sewa, biaya layanan, diskon voucher, denda, dll). */
class Hitung
{
    /** Durasi sewa inklusif: 4 s.d. 8 April = 5 hari. */
    public static function durasi($mulai, $selesai): int
    {
        return (int) Carbon::parse($mulai)->startOfDay()->diffInDays(Carbon::parse($selesai)->startOfDay()) + 1;
    }

    /** Biaya layanan & asuransi: 2% dari nilai dasar, minimal Rp2.000, maksimal Rp20.000 (0 bila dasar 0). */
    public static function biayaLayanan(float $dasar): float
    {
        if ($dasar <= 0) {
            return 0;
        }

        return (float) min(max(round($dasar * 0.02), 2000), 20000);
    }

    /** Selisih bayar tukar tambah (tidak pernah negatif). */
    public static function selisihTukarTambah(float $harga, float $estimasi): float
    {
        return max($harga - $estimasi, 0);
    }

    /** Diskon voucher; 0 bila voucher tidak valid untuk layanan / nilai dasar tersebut. */
    public static function diskonVoucher(?Voucher $v, string $tipe, float $dasar): float
    {
        if (!$v || !$v->is_aktif || now()->lt($v->mulai_berlaku) || now()->gt($v->akhir_berlaku)
            || $v->terpakai >= $v->kuota || $dasar < $v->min_belanja
            || !in_array($v->berlaku_untuk, ['SEMUA', $tipe], true)) {
            return 0;
        }

        $diskon = $v->tipe_diskon === 'PERSEN' ? round($dasar * $v->nilai_diskon / 100) : (float) $v->nilai_diskon;
        if ($v->tipe_diskon === 'PERSEN' && $v->maks_diskon > 0) {
            $diskon = min($diskon, $v->maks_diskon);
        }

        return (float) min($diskon, $dasar);
    }

    /** Denda sewa terlambat = hari terlambat x tarif/hari x jumlah, dibatasi sebesar deposit. */
    public static function denda(OrderItem $item, $tglKembali): float
    {
        $telat = max((int) Carbon::parse($item->tgl_sewa_selesai)->startOfDay()->diffInDays(Carbon::parse($tglKembali)->startOfDay(), false), 0);

        return (float) min($telat * $item->harga_satuan * $item->jumlah, $item->deposit);
    }

    /** Biaya admin penarikan dana ke e-wallet. */
    public static function biayaTarik(): float
    {
        return 2500;
    }

    /** Jumlah unit yang sudah dibooking pada rentang tanggal yang beririsan (Query Builder). */
    public static function bentrokSewa(int $listingId, $mulai, $selesai): int
    {
        return (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->where('oi.listing_id', $listingId)
            ->where('oi.tipe_layanan', 'SEWA')
            ->whereNotIn('o.status', ['DIBATALKAN', 'SELESAI'])
            ->whereDate('oi.tgl_sewa_mulai', '<=', $selesai)
            ->whereDate('oi.tgl_sewa_selesai', '>=', $mulai)
            ->sum('oi.jumlah');
    }
}
```

---

## 7. Lima Transaksi

| Kode | Transaksi | Pelaku | Service | Berkas |
|---|---|---|---|---|
| T1 | Pemesanan (header-detail) | USER pembeli | `CheckoutService::checkout` | `KeranjangController@checkout` |
| T2 | Pengajuan Listing (dua role) | USER lalu ADMIN | `PengajuanListingService` | `Admin\PengajuanController` |
| T3 | Serah Terima & Pengecekan | USER pembeli dan penjual | `PesananService::hasilPengecekan` | `PesananController@cek` |
| T4 | Penawaran Tukar Tambah | USER pembeli lalu USER penjual | `TukarTambahService` | `TawarController` |
| T5 | Pengembalian Sewa | USER penjual | `PesananService::kembalikanSewa` | `PesananController@kembali` |

### 7.1 T1 Pemesanan: header dan detail dalam `DB::transaction()`

Satu checkout membuat satu **header** `orders` per penjual dengan banyak **detail** `order_items`. Semuanya di dalam satu transaksi database: jika langkah mana pun gagal (stok, voucher, tanggal sewa), tidak ada order setengah jadi dan stok tidak berubah.

```php
public function checkout(User $user, string $tipe, ?string $kodeVoucher = null, ?int $safezoneId = null): Collection
{
    return DB::transaction(function () use ($user, $tipe, $kodeVoucher, $safezoneId) {
        $cart = Cart::where('user_id', $user->user_id)->firstOrFail();

        $items = CartItem::where('cart_id', $cart->cart_id)
            ->whereHas('listing', fn ($q) => $q->where('tipe_layanan', $tipe))
            ->orderBy('cart_item_id')->get();

        if ($items->isEmpty()) {
            throw new BisnisException('Keranjang untuk layanan ini masih kosong');
        }

        // kunci baris barang agar stok tidak diperebutkan checkout lain
        $listings = Listing::whereIn('listing_id', $items->pluck('listing_id'))->lockForUpdate()->get()->keyBy('listing_id');
        $items->each(fn (CartItem $i) => $i->setRelation('listing', $listings[$i->listing_id]));

        $this->validasi($items, $user, $tipe);

        $voucher = null;
        if ($kodeVoucher) {
            $voucher = Voucher::where('kode', strtoupper(trim($kodeVoucher)))->first();
            if (!$voucher) {
                throw new BisnisException('Kode voucher tidak ditemukan');
            }
        }
        if ($safezoneId && !Safezone::where('safezone_id', $safezoneId)->where('is_verified', true)->exists()) {
            throw new BisnisException('SafeZone tidak valid atau belum terverifikasi');
        }

        $orders = collect();
        $voucherDipakai = false;

        foreach ($items->sortBy(fn ($i) => $i->listing->seller_id)->groupBy(fn ($i) => $i->listing->seller_id) as $sellerId => $rows) {
            $subtotal = $deposit = $potongan = 0.0;
            foreach ($rows as $r) {
                $subtotal += $r->subtotal_item;
                $deposit += $r->deposit_item;
                $potongan += $r->offer ? (float) $r->offer->estimasi_nilai : 0;
            }
            $potongan = min($potongan, $subtotal);

            $diskon = 0.0;
            $voucherOrder = null;
            if ($voucher && !$voucherDipakai) {
                $diskon = Hitung::diskonVoucher($voucher, $tipe, $subtotal - $potongan);
                if ($diskon > 0) {
                    $voucherDipakai = true;
                    $voucherOrder = $voucher;
                }
            }

            $biaya = Hitung::biayaLayanan($subtotal - $potongan);

            // header
            $order = Order::create([
                'kode_order' => 'TMP-' . uniqid(), 'buyer_id' => $user->user_id, 'seller_id' => $sellerId,
                'voucher_id' => $voucherOrder?->voucher_id, 'subtotal' => $subtotal, 'potongan_tukar_tambah' => $potongan,
                'total_deposit' => $deposit, 'diskon_voucher' => $diskon, 'biaya_layanan' => $biaya,
                'total_bayar' => ($subtotal - $potongan) - $diskon + $biaya + $deposit,
                'safezone_id' => $safezoneId ?: $rows->first()->listing->safezone_id,
            ]);
            $order->update(['kode_order' => sprintf('SRK-%s-%05d', now()->year, $order->order_id)]);

            // detail + reservasi stok
            foreach ($rows as $r) {
                $l = $r->listing;
                $sewa = $l->tipe_layanan === 'SEWA';
                OrderItem::create([
                    'order_id' => $order->order_id, 'listing_id' => $l->listing_id, 'tipe_layanan' => $l->tipe_layanan,
                    'harga_satuan' => $sewa ? $l->harga_sewa_per_hari : $l->harga, 'jumlah' => $r->jumlah,
                    'tgl_sewa_mulai' => $r->tgl_sewa_mulai, 'tgl_sewa_selesai' => $r->tgl_sewa_selesai,
                    'durasi_hari' => $r->durasi_hari, 'deposit' => $r->deposit_item, 'offer_id' => $r->offer_id,
                    'subtotal' => $r->subtotal_item,
                ]);

                if (!$sewa) {
                    $l->stok -= $r->jumlah;
                    if ($l->stok <= 0) {
                        $l->status = 'TERJUAL';
                    }
                    $l->save();
                }
            }

            if ($voucherOrder) {
                VoucherUsage::create(['voucher_id' => $voucherOrder->voucher_id, 'user_id' => $user->user_id, 'order_id' => $order->order_id]);
                $voucherOrder->increment('terpakai');
            }

            $orders->push($order);
        }

        if ($voucher && !$voucherDipakai) {
            throw new BisnisException('Voucher tidak dapat dipakai untuk pesanan ini (periksa masa berlaku, kuota, dan minimal belanja)');
        }

        CartItem::whereIn('cart_item_id', $items->pluck('cart_item_id'))->delete();

        return $orders;
    });
}
```

Langkah penting:
1. `lockForUpdate()` pada baris `listings` mencegah dua pembeli memperebutkan stok terakhir.
2. `validasi()` memeriksa barang aktif, bukan milik sendiri, stok, tanggal dan durasi sewa, bentrok jadwal, dan penawaran tukar tambah.
3. Voucher dipakai pada order pertama yang memenuhi syarat; bila voucher diberikan tetapi tidak terpakai, exception dilempar **setelah** order dibuat sehingga seluruhnya di-rollback (diuji di `test_t1_satu_checkout_banyak_penjual_membuat_banyak_header_dan_gagal_penuh_dengan_rollback`).
4. Stok berkurang dan status berubah `TERJUAL` bila habis (perubahan pada data master lain).
5. Kode order `SRK-<tahun>-<id 5 digit>` dibuat setelah `order_id` diketahui.

Validasi per item:

```php
private function validasi(Collection $items, User $user, string $tipe): void
{
    foreach ($items as $i) {
        $l = $i->listing;

        if ($l->status !== 'AKTIF') {
            throw new BisnisException('Ada barang di keranjang yang sudah tidak tersedia');
        }
        if ((int) $l->seller_id === (int) $user->user_id) {
            throw new BisnisException('Anda tidak dapat membeli barang milik sendiri');
        }

        if ($l->tipe_layanan !== 'SEWA' && $i->jumlah > $l->stok) {
            throw new BisnisException('Stok barang tidak mencukupi');
        }

        if ($l->tipe_layanan === 'SEWA') {
            if (!$i->tgl_sewa_mulai || !$i->tgl_sewa_selesai || $i->tgl_sewa_selesai->lt($i->tgl_sewa_mulai) || $i->tgl_sewa_mulai->lt(today())) {
                throw new BisnisException('Tanggal sewa belum diisi dengan benar');
            }
            $durasi = Hitung::durasi($i->tgl_sewa_mulai, $i->tgl_sewa_selesai);
            if ($durasi < ($l->min_durasi_hari ?? 1) || $durasi > ($l->max_durasi_hari ?? 365)) {
                throw new BisnisException('Durasi sewa di luar batas yang ditentukan penjual');
            }
            if (Hitung::bentrokSewa($l->listing_id, $i->tgl_sewa_mulai, $i->tgl_sewa_selesai) + $i->jumlah > $l->stok) {
                throw new BisnisException('Jadwal sewa bentrok dengan penyewa lain');
            }
        }

        if ($i->offer_id) {
            $o = $i->offer;
            if (!$o || $o->status !== 'DITERIMA' || (int) $o->buyer_id !== (int) $user->user_id) {
                throw new BisnisException('Penawaran tukar tambah belum diterima penjual');
            }
        } elseif ($tipe === 'TUKAR_TAMBAH') {
            throw new BisnisException('Barang tukar tambah memerlukan penawaran yang sudah diterima');
        }
    }
}
```

Keranjang memakai service tersendiri yang memvalidasi sebelum menyimpan:

```php
public function tambah(User $user, Listing $listing, array $data): CartItem
{
    if ($listing->status !== 'AKTIF') {
        throw new BisnisException('Barang tidak tersedia');
    }
    if ((int) $listing->seller_id === (int) $user->user_id) {
        throw new BisnisException('Anda tidak dapat membeli / menyewa barang milik sendiri');
    }

    $jumlah = max(1, (int) ($data['jumlah'] ?? 1));
    if ($listing->tipe_layanan !== 'SEWA' && $jumlah > $listing->stok) {
        throw new BisnisException('Jumlah melebihi stok tersedia');
    }

    $mulai = $selesai = null;
    if ($listing->tipe_layanan === 'SEWA') {
        $mulai = $data['tgl_sewa_mulai'] ?? null;
        $selesai = $data['tgl_sewa_selesai'] ?? null;
        if (!$mulai || !$selesai) {
            throw new BisnisException('Tanggal mulai dan selesai sewa wajib diisi');
        }
        if ($selesai < $mulai || $mulai < now()->toDateString()) {
            throw new BisnisException('Rentang tanggal sewa tidak valid');
        }
    }

    $offerId = $data['offer_id'] ?? null;
    if ($offerId) {
        $offer = TradeInOffer::find($offerId);
        if (!$offer || $offer->status !== 'DITERIMA' || (int) $offer->buyer_id !== (int) $user->user_id || (int) $offer->listing_id !== (int) $listing->listing_id) {
            throw new BisnisException('Penawaran tukar tambah tidak valid atau belum diterima penjual');
        }
    }

    return DB::transaction(function () use ($user, $listing, $jumlah, $mulai, $selesai, $offerId) {
        $cart = $user->cart;
        CartItem::where('cart_id', $cart->cart_id)->where('listing_id', $listing->listing_id)->delete();

        return CartItem::create([
            'cart_id' => $cart->cart_id, 'listing_id' => $listing->listing_id, 'jumlah' => $jumlah,
            'tgl_sewa_mulai' => $mulai, 'tgl_sewa_selesai' => $selesai, 'offer_id' => $offerId,
        ]);
    });
}
```

### 7.2 T2 Pengajuan Listing: alur status dua role

Pengguna (Role 2) mengajukan; admin (Role 1) menyetujui atau menolak. Status data master `listings` ikut berubah.

```php
<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Listing;
use App\Models\Notifikasi;
use App\Models\PengajuanListing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * TRANSAKSI T2 - Pengajuan listing (alur status dua role):
 *   pengguna (Role 2) mengajukan -> admin (Role 1) menyetujui / menolak
 *   -> status data master listing berubah menjadi AKTIF / DITOLAK.
 */
class PengajuanListingService
{
    public function ajukan(User $penjual, int $listingId): PengajuanListing
    {
        return DB::transaction(function () use ($penjual, $listingId) {
            $l = Listing::where('listing_id', $listingId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
            if (!$l) {
                throw new BisnisException('Listing tidak ditemukan');
            }
            if (!in_array($l->status, ['DRAFT', 'DITOLAK', 'NONAKTIF'], true) || PengajuanListing::where('listing_id', $listingId)->where('status', 'MENUNGGU')->exists()) {
                throw new BisnisException('Listing ini tidak dapat diajukan (sudah diajukan atau sedang aktif)');
            }

            $l->update(['status' => 'DIAJUKAN']);
            $p = PengajuanListing::create(['listing_id' => $listingId, 'diajukan_oleh' => $penjual->user_id]);

            foreach (User::whereHas('role', fn ($q) => $q->where('kode', 'ADMIN'))->pluck('user_id') as $adminId) {
                Notifikasi::kirim($adminId, 'Pengajuan listing baru', 'Listing "' . mb_substr($l->judul, 0, 80) . '" menunggu peninjauan.', 'SISTEM', $p->pengajuan_id);
            }

            return $p;
        });
    }

    public function tinjau(User $admin, int $pengajuanId, bool $setuju, ?string $catatan): PengajuanListing
    {
        return DB::transaction(function () use ($admin, $pengajuanId, $setuju, $catatan) {
            $p = PengajuanListing::with('listing')->lockForUpdate()->find($pengajuanId);
            if (!$p) {
                throw new BisnisException('Pengajuan tidak ditemukan');
            }
            if ($p->status !== 'MENUNGGU') {
                throw new BisnisException('Pengajuan ini sudah ditinjau');
            }
            if (!$setuju && !$catatan) {
                throw new BisnisException('Alasan penolakan wajib diisi');
            }

            $p->update(['status' => $setuju ? 'DISETUJUI' : 'DITOLAK', 'ditinjau_oleh' => $admin->user_id, 'catatan_admin' => $catatan, 'ditinjau_at' => now()]);
            $p->listing->update(['status' => $setuju ? 'AKTIF' : 'DITOLAK']);

            Notifikasi::kirim($p->diajukan_oleh, $setuju ? 'Listing disetujui' : 'Listing ditolak',
                'Listing "' . mb_substr($p->listing->judul, 0, 80) . '" ' . ($setuju ? 'sekarang tayang di katalog.' : 'ditolak: ' . $catatan), 'SISTEM', $p->listing_id);

            return $p;
        });
    }
}
```

Sisi admin (`Admin\PengajuanController`) hanya meneruskan keputusan ke `tinjau()`; route-nya berada di grup `role:ADMIN`, sehingga USER mendapat 403 walau mengirim permintaan yang sama.

### 7.3 T3 Serah Terima dan Pengecekan

Setelah dibayar, penjual menerima (memilih SafeZone dan jadwal), keduanya mengonfirmasi hadir, lalu pembeli memutuskan barang lolos atau tidak.

```php
public function respon(User $penjual, int $orderId, bool $terima, ?int $safezoneId, ?string $jadwal, ?string $alasan): Order
{
    return DB::transaction(function () use ($penjual, $orderId, $terima, $safezoneId, $jadwal, $alasan) {
        $order = Order::where('order_id', $orderId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
        if (!$order) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'DIBAYAR') {
            throw new BisnisException('Pesanan ini tidak sedang menunggu tanggapan penjual');
        }

        if (!$terima) {
            return $this->refund($order, 'Ditolak penjual' . ($alasan ? ': ' . $alasan : ''));
        }

        if (!$safezoneId || !Safezone::where('safezone_id', $safezoneId)->where('is_verified', true)->exists()) {
            throw new BisnisException('Pilih SafeZone terverifikasi untuk serah terima');
        }
        if (!$jadwal || Carbon::parse($jadwal)->lte(now())) {
            throw new BisnisException('Jadwal serah terima harus di waktu yang akan datang');
        }

        $this->ubahStatus($order, 'MENUNGGU_SERAH_TERIMA', ['safezone_id' => $safezoneId, 'jadwal_serah_terima' => $jadwal]);
        Handover::create(['order_id' => $order->order_id, 'safezone_id' => $safezoneId, 'jenis' => 'SERAH_TERIMA', 'jadwal' => $jadwal]);

        return $order;
    });
}
```

```php
public function konfirmasiSerahTerima(User $user, int $orderId): Handover
{
    return DB::transaction(function () use ($user, $orderId) {
        $order = Order::lockForUpdate()->find($orderId);
        if (!$order || !in_array((int) $user->user_id, [(int) $order->buyer_id, (int) $order->seller_id], true)) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'MENUNGGU_SERAH_TERIMA') {
            throw new BisnisException('Pesanan ini tidak sedang menunggu serah terima');
        }

        $h = Handover::where('order_id', $orderId)->where('jenis', 'SERAH_TERIMA')->latest('handover_id')->firstOrFail();
        $h->update((int) $user->user_id === (int) $order->buyer_id ? ['dikonfirmasi_pembeli' => true] : ['dikonfirmasi_penjual' => true]);

        if ($h->dikonfirmasi_pembeli && $h->dikonfirmasi_penjual) {
            $h->update(['dikonfirmasi_at' => now()]);
            $this->ubahStatus($order, 'DIPERIKSA');
        }

        return $h;
    });
}
```

```php
public function hasilPengecekan(User $pembeli, int $orderId, string $hasil, ?string $catatan): Order
{
    if (!in_array($hasil, ['LOLOS', 'TIDAK_LOLOS'], true)) {
        throw new BisnisException('Hasil pengecekan tidak valid');
    }

    return DB::transaction(function () use ($pembeli, $orderId, $hasil, $catatan) {
        $order = Order::where('order_id', $orderId)->where('buyer_id', $pembeli->user_id)->lockForUpdate()->first();
        if (!$order) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'DIPERIKSA') {
            throw new BisnisException('Pesanan ini belum / tidak sedang dalam tahap pengecekan barang');
        }

        Handover::where('order_id', $orderId)->where('jenis', 'SERAH_TERIMA')
            ->update(['hasil_cek' => $hasil, 'catatan_cek' => $catatan, 'dicek_oleh' => $pembeli->user_id]);

        if ($hasil === 'LOLOS') {
            $this->dompet->kredit($order->seller_id, 'PENDAPATAN', $order->subtotal - $order->potongan_tukar_tambah,
                'Pendapatan pesanan ' . $order->kode_order, $order->order_id);

            if ($order->total_deposit > 0) {
                // sewa: biaya sewa dilepas, deposit tetap ditahan sampai barang dikembalikan
                Escrow::where('order_id', $orderId)->update(['jumlah_ditahan' => 0]);
                $this->ubahStatus($order, 'BERJALAN');

                foreach ($order->items()->where('tipe_layanan', 'SEWA')->get() as $item) {
                    RentalReturn::create(['order_item_id' => $item->order_item_id, 'listing_id' => $item->listing_id, 'jatuh_tempo' => $item->tgl_sewa_selesai]);

                    $listing = Listing::lockForUpdate()->find($item->listing_id);
                    $sedangDisewa = (int) OrderItem::where('listing_id', $item->listing_id)->whereHas('order', fn ($q) => $q->where('status', 'BERJALAN'))->sum('jumlah');
                    if ($listing->status === 'AKTIF' && $listing->stok <= $sedangDisewa) {
                        $listing->update(['status' => 'DISEWA']);
                    }
                }
            } else {
                Escrow::where('order_id', $orderId)->update(['status' => 'DILEPAS_KE_PENJUAL', 'dilepas_at' => now()]);
                $this->ubahStatus($order, 'SELESAI');
            }
        } else {
            Escrow::where('order_id', $orderId)->update(['status' => 'SENGKETA']);
            $this->ubahStatus($order, 'SENGKETA', ['catatan' => mb_substr((string) $catatan, 0, 255)]);

            SupportTicket::create([
                'kategori' => 'BARANG_TIDAK_SESUAI', 'user_id' => $pembeli->user_id, 'order_id' => $order->order_id,
                'subjek' => 'Barang tidak lolos pengecekan - ' . $order->kode_order,
                'deskripsi' => $catatan ?: 'Pembeli menandai barang tidak lolos pengecekan di SafeZone.', 'prioritas' => 'TINGGI',
            ]);
        }

        return $order;
    });
}
```

- **LOLOS:** saldo penjual bertambah sebesar `subtotal - potongan_tukar_tambah` lewat `DompetService`; escrow `DILEPAS_KE_PENJUAL`; order `SELESAI`. Untuk sewa, hanya biaya sewa yang dicairkan, deposit tetap ditahan, order `BERJALAN`, dan `rental_returns` dibuat.
- **TIDAK_LOLOS:** order dan escrow `SENGKETA`, dana tidak bergerak, dan **tiket bantuan prioritas TINGGI dibuat otomatis**.
- Pelaku dicatat di `handovers.dicek_oleh`.

### 7.4 T4 Penawaran Tukar Tambah

```php
<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Listing;
use App\Models\Notifikasi;
use App\Models\TradeInOffer;
use App\Models\User;
use App\Support\Hitung;
use Illuminate\Support\Facades\DB;

/**
 * TRANSAKSI T4 - Penawaran tukar tambah: diajukan pembeli (merujuk listing), ditanggapi penjual
 * (MENUNGGU -> DITERIMA / DITOLAK / DIBATALKAN / KEDALUWARSA). Penawaran yang diterima menjadi potongan harga saat checkout (T1).
 */
class TukarTambahService
{
    public function ajukan(User $pembeli, int $listingId, array $data): TradeInOffer
    {
        return DB::transaction(function () use ($pembeli, $listingId, $data) {
            $l = Listing::find($listingId);
            if (!$l || $l->status !== 'AKTIF') {
                throw new BisnisException('Barang tidak ditemukan atau tidak aktif');
            }
            if ((int) $l->seller_id === (int) $pembeli->user_id) {
                throw new BisnisException('Anda tidak dapat menawar barang milik sendiri');
            }
            if ($l->tipe_layanan === 'SEWA' || ($l->tipe_layanan === 'PRELOVED' && !$l->terima_tukar_tambah)) {
                throw new BisnisException('Barang ini tidak menerima tukar tambah');
            }
            if (($data['estimasi_nilai'] ?? 0) <= 0) {
                throw new BisnisException('Estimasi nilai barang tukar harus lebih dari 0');
            }
            if (TradeInOffer::where('listing_id', $listingId)->where('buyer_id', $pembeli->user_id)->where('status', 'MENUNGGU')->exists()) {
                throw new BisnisException('Anda masih memiliki penawaran yang menunggu untuk barang ini');
            }

            $offer = TradeInOffer::create($data + [
                'listing_id' => $listingId, 'buyer_id' => $pembeli->user_id,
                'selisih_bayar' => Hitung::selisihTukarTambah($l->harga, (float) $data['estimasi_nilai']),
            ]);

            Notifikasi::kirim($l->seller_id, 'Penawaran tukar tambah baru',
                'Ada penawaran "' . mb_substr($offer->nama_barang_tukar, 0, 60) . '" untuk "' . mb_substr($l->judul, 0, 60) . '".', 'TRANSAKSI', $offer->offer_id);

            return $offer;
        });
    }

    public function tanggapi(User $penjual, int $offerId, bool $terima, ?string $catatan): TradeInOffer
    {
        return DB::transaction(function () use ($penjual, $offerId, $terima, $catatan) {
            $offer = TradeInOffer::with('listing')->lockForUpdate()->find($offerId);
            if (!$offer || (int) $offer->listing->seller_id !== (int) $penjual->user_id) {
                throw new BisnisException('Penawaran tidak ditemukan');
            }
            if ($offer->status !== 'MENUNGGU') {
                throw new BisnisException('Penawaran ini sudah ditanggapi');
            }

            $offer->update(['status' => $terima ? 'DITERIMA' : 'DITOLAK', 'catatan_penjual' => $catatan, 'responded_at' => now()]);

            Notifikasi::kirim($offer->buyer_id, $terima ? 'Penawaran tukar tambah diterima' : 'Penawaran tukar tambah ditolak',
                'Penawaran Anda untuk "' . $offer->listing->judul . '" ' . ($terima ? 'diterima. Silakan lanjut ke keranjang.' : 'ditolak penjual.'), 'TRANSAKSI', $offerId);

            return $offer;
        });
    }

    public function batal(User $pembeli, int $offerId): void
    {
        $n = TradeInOffer::where('offer_id', $offerId)->where('buyer_id', $pembeli->user_id)->where('status', 'MENUNGGU')
            ->update(['status' => 'DIBATALKAN', 'responded_at' => now()]);

        if (!$n) {
            throw new BisnisException('Penawaran tidak dapat dibatalkan.');
        }
    }
}
```

Selisih bayar dihitung `Hitung::selisihTukarTambah`. Penawaran berstatus `DITERIMA` baru boleh masuk keranjang (`KeranjangService`), lalu menjadi `potongan_tukar_tambah` pada T1.

### 7.5 T5 Pengembalian Sewa

```php
public function kembalikanSewa(User $penjual, int $orderId, string $kondisi, ?string $catatan): Order
{
    $persen = ['BAIK' => 0, 'RUSAK_RINGAN' => 0.25, 'RUSAK_BERAT' => 0.7, 'HILANG' => 1];
    if (!isset($persen[$kondisi])) {
        throw new BisnisException('Kondisi barang kembali tidak valid');
    }

    return DB::transaction(function () use ($penjual, $orderId, $kondisi, $catatan, $persen) {
        $order = Order::where('order_id', $orderId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
        if (!$order) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'BERJALAN') {
            throw new BisnisException('Pesanan ini tidak sedang dalam masa sewa');
        }

        $totalPotong = $totalKembali = 0.0;
        $returns = RentalReturn::with('orderItem')->whereHas('orderItem', fn ($q) => $q->where('order_id', $orderId))
            ->whereIn('status', ['BERJALAN', 'TERLAMBAT'])->get();

        foreach ($returns as $rr) {
            $item = $rr->orderItem;
            $telat = max((int) Carbon::parse($rr->jatuh_tempo)->startOfDay()->diffInDays(today(), false), 0);
            $denda = Hitung::denda($item, today());
            $potong = min($item->deposit, $denda + $item->deposit * $persen[$kondisi]);

            $rr->update([
                'dikembalikan_at' => now(), 'hari_terlambat' => $telat, 'denda' => $potong, 'kondisi_kembali' => $kondisi,
                'deposit_dikembalikan' => $item->deposit - $potong, 'catatan' => $catatan, 'dikonfirmasi_oleh' => $penjual->user_id,
                'status' => ($kondisi === 'BAIK' && $telat === 0) ? 'SELESAI' : 'BERMASALAH',
            ]);

            $totalPotong += $potong;
            $totalKembali += $item->deposit - $potong;
        }

        if ($totalKembali > 0) {
            $this->dompet->kredit($order->buyer_id, 'REFUND', $totalKembali, 'Pengembalian deposit sewa ' . $order->kode_order, $order->order_id);
        }
        if ($totalPotong > 0) {
            $this->dompet->kredit($penjual->user_id, 'DENDA', $totalPotong, 'Denda / ganti rugi sewa ' . $order->kode_order, $order->order_id);
        }

        Escrow::where('order_id', $orderId)->update([
            'status' => $totalPotong > 0 ? 'DILEPAS_KE_PENJUAL' : 'DIKEMBALIKAN_KE_PEMBELI', 'dilepas_at' => now(),
        ]);
        Listing::whereIn('listing_id', $order->items()->pluck('listing_id'))->where('status', 'DISEWA')->update(['status' => 'AKTIF']);
        $this->ubahStatus($order, 'SELESAI');

        return $order;
    });
}
```

Rumus per item sewa: `denda = Hitung::denda(...)`, `potongan kondisi = deposit x {BAIK 0, RUSAK_RINGAN 25%, RUSAK_BERAT 70%, HILANG 100%}`, `potong = MIN(deposit, denda + potongan kondisi)`. Sisa deposit dikreditkan ke penyewa, potongan ke penjual (`DENDA`), listing kembali `AKTIF`, order `SELESAI`. Pelaku dicatat di `rental_returns.dikonfirmasi_oleh`.

---

## 8. Layanan Pendukung: Pembayaran, Dompet, Tiket, Chat

### 8.1 Pembayaran dan escrow

```php
public function buatPembayaran(User $pembeli, int $orderId, string $metode, ?string $bank): Payment
{
    return DB::transaction(function () use ($pembeli, $orderId, $metode, $bank) {
        $order = Order::where('order_id', $orderId)->where('buyer_id', $pembeli->user_id)->lockForUpdate()->first();
        if (!$order) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'MENUNGGU_PEMBAYARAN') {
            throw new BisnisException('Pesanan ini tidak sedang menunggu pembayaran');
        }
        if (!in_array($metode, ['VIRTUAL_ACCOUNT', 'QRIS'], true)) {
            throw new BisnisException('Metode pembayaran tidak dikenal');
        }

        $va = $qr = null;
        if ($metode === 'VIRTUAL_ACCOUNT') {
            $prefix = ['BCA' => '80777', 'BNI' => '8808', 'MANDIRI' => '88908', 'PERMATA' => '8528', 'BRI' => '26215'][$bank] ?? null;
            if (!$prefix) {
                throw new BisnisException('Pilih bank untuk Virtual Account');
            }
            $va = $prefix . str_pad((string) $order->order_id, 6, '0', STR_PAD_LEFT) . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
            $exp = now()->addHours(24);
        } else {
            $bank = null;
            $qr = 'SIRKULA-QRIS|' . $order->kode_order . '|' . (int) $order->total_bayar;
            $exp = now()->addMinutes(15);
        }

        // tagihan lama yang masih pending dianggap digantikan
        Payment::where('order_id', $order->order_id)->where('status', 'PENDING')->update(['status' => 'KEDALUWARSA']);

        return Payment::create([
            'order_id' => $order->order_id, 'metode' => $metode, 'bank' => $bank, 'nomor_va' => $va, 'qr_payload' => $qr,
            'referensi_gateway' => (string) \Illuminate\Support\Str::uuid(), 'jumlah' => $order->total_bayar, 'kedaluwarsa_at' => $exp,
        ]);
    });
}
```

```php
public function konfirmasiPembayaran(int $paymentId): Payment
{
    return DB::transaction(function () use ($paymentId) {
        $pay = Payment::lockForUpdate()->find($paymentId);
        $order = $pay ? Order::lockForUpdate()->find($pay->order_id) : null;
        if (!$pay) {
            throw new BisnisException('Pembayaran tidak ditemukan');
        }
        if ($pay->status !== 'PENDING' || $order->status !== 'MENUNGGU_PEMBAYARAN') {
            throw new BisnisException('Tagihan ini sudah tidak dapat dibayar');
        }
        if ($pay->kedaluwarsa_at->lt(now())) {
            throw new BisnisException('Tagihan pembayaran sudah kedaluwarsa');
        }

        $pay->update(['status' => 'BERHASIL', 'dibayar_at' => now()]);
        $this->ubahStatus($order, 'DIBAYAR');
        Escrow::create([
            'order_id' => $order->order_id, 'payment_id' => $pay->payment_id,
            'jumlah_ditahan' => $order->total_bayar - $order->total_deposit, 'deposit_ditahan' => $order->total_deposit,
            'ditahan_at' => now(),
        ]);

        return $pay;
    });
}
```

Di produksi, `konfirmasiPembayaran` dipanggil webhook bank atau payment gateway; pada demo dipanggil tombol "Simulasikan Pembayaran". Dana lalu berada di tabel `escrow` sampai T3 atau pembatalan.

### 8.2 Pembatalan, refund, dan efek samping status

```php
public function refund(Order $order, string $alasan): Order
{
    return DB::transaction(function () use ($order, $alasan) {
        $escrow = Escrow::where('order_id', $order->order_id)->lockForUpdate()->first();

        if ($escrow && $escrow->status === 'DITAHAN') {
            $this->dompet->kredit($order->buyer_id, 'REFUND', $order->total_bayar, 'Refund pesanan: ' . $alasan, $order->order_id);
            $escrow->update(['status' => 'DIKEMBALIKAN_KE_PEMBELI', 'dilepas_at' => now()]);
            Payment::where('order_id', $order->order_id)->where('status', 'BERHASIL')->update(['status' => 'REFUND']);
        } else {
            Payment::where('order_id', $order->order_id)->where('status', 'PENDING')->update(['status' => 'KEDALUWARSA']);
        }

        $this->ubahStatus($order, 'DIBATALKAN', ['catatan' => mb_substr($alasan, 0, 255)]);

        return $order;
    });
}
```

```php
private function ubahStatus(Order $order, string $status, array $extra = []): void
{
    $lama = $order->status;
    $order->update(['status' => $status] + $extra);

    if ($status === 'DIBATALKAN' && $lama !== 'DIBATALKAN') {
        foreach ($order->items()->where('tipe_layanan', '<>', 'SEWA')->get() as $item) {
            $l = Listing::lockForUpdate()->find($item->listing_id);
            $l->stok += $item->jumlah;
            if ($l->status === 'TERJUAL') {
                $l->status = 'AKTIF';
            }
            $l->save();
        }
        if ($order->voucher_id) {
            VoucherUsage::where('order_id', $order->order_id)->delete();
            Voucher::where('voucher_id', $order->voucher_id)->where('terpakai', '>', 0)->decrement('terpakai');
        }
    }

    if ($status === $lama) {
        return;
    }

    $judul = 'Pesanan ' . $order->kode_order;
    Notifikasi::kirim($order->buyer_id, $judul, match ($status) {
        'DIBAYAR' => 'Pembayaran diterima. Dana ditahan aman di SirkulaPay Escrow.',
        'MENUNGGU_SERAH_TERIMA' => 'Penjual menerima pesanan. Cek jadwal & lokasi SafeZone serah terima.',
        'DIPERIKSA' => 'Serah terima dikonfirmasi. Periksa barang lalu beri keputusan lolos / tidak.',
        'BERJALAN' => 'Masa sewa dimulai. Kembalikan barang sebelum jatuh tempo.',
        'SELESAI' => 'Transaksi selesai. Jangan lupa beri ulasan.',
        'DIBATALKAN' => 'Pesanan dibatalkan. Dana (bila sudah dibayar) dikembalikan ke saldo SirkulaPay.',
        'SENGKETA' => 'Barang ditandai tidak lolos. Tim CS Sirkula akan membantu.',
        default => 'Status pesanan diperbarui.',
    }, 'TRANSAKSI', $order->order_id);

    if (in_array($status, ['DIBAYAR', 'DIBATALKAN', 'DIPERIKSA', 'SELESAI', 'SENGKETA'], true)) {
        Notifikasi::kirim($order->seller_id, $judul, match ($status) {
            'DIBAYAR' => 'Pesanan baru sudah dibayar. Terima atau tolak permintaan ini.',
            'DIBATALKAN' => 'Pesanan dibatalkan.',
            'DIPERIKSA' => 'Pembeli sedang memeriksa barang.',
            'SELESAI' => 'Transaksi selesai. Dana masuk ke saldo SirkulaPay Anda.',
            default => 'Pembeli menandai barang tidak lolos. Tim CS Sirkula akan menghubungi Anda.',
        }, 'TRANSAKSI', $order->order_id);
    }
}
```

`ubahStatus` adalah satu-satunya jalan mengubah status order: ia memulihkan stok dan voucher saat batal serta mengirim notifikasi ke pembeli dan penjual. (Logika yang sama di versi MySQL dulu berada di trigger.)

### 8.3 Dompet SirkulaPay

Seluruh perubahan saldo lewat satu pintu `mutasi()`:

```php
<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\EwalletAccount;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Support\Hitung;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan saldo dompet SirkulaPay lewat satu pintu: mutasi().
 * Saldo diperbarui bersama pencatatan mutasi dalam satu transaksi database,
 * dengan baris dompet dikunci (lockForUpdate) agar aman dari balapan data.
 */
class DompetService
{
    public function mutasi(int $userId, string $tipe, string $arah, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        if ($jumlah <= 0) {
            throw new BisnisException('Jumlah mutasi harus lebih dari 0');
        }

        return DB::transaction(function () use ($userId, $tipe, $arah, $jumlah, $keterangan, $orderId) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $saldo = (float) $wallet->saldo;

            if ($arah === 'KELUAR') {
                if ($saldo < $jumlah) {
                    throw new BisnisException('Saldo SirkulaPay tidak mencukupi');
                }
                $saldo -= $jumlah;
            } else {
                $saldo += $jumlah;
            }

            $wallet->update(['saldo' => $saldo]);

            return WalletTransaction::create([
                'wallet_id' => $wallet->wallet_id, 'order_id' => $orderId, 'tipe' => $tipe, 'arah' => $arah,
                'jumlah' => $jumlah, 'saldo_sesudah' => $saldo, 'keterangan' => $keterangan,
            ]);
        });
    }

    public function kredit(int $userId, string $tipe, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        return $this->mutasi($userId, $tipe, 'MASUK', $jumlah, $keterangan, $orderId);
    }

    public function debit(int $userId, string $tipe, float $jumlah, string $keterangan, ?int $orderId = null): WalletTransaction
    {
        return $this->mutasi($userId, $tipe, 'KELUAR', $jumlah, $keterangan, $orderId);
    }

    /** Pengguna mengajukan penarikan: saldo berkurang (jumlah + biaya admin), status DIPROSES. */
    public function ajukanPenarikan(User $user, int $ewalletId, float $jumlah): Withdrawal
    {
        if (!EwalletAccount::where('ewallet_id', $ewalletId)->where('user_id', $user->user_id)->exists()) {
            throw new BisnisException('Rekening e-wallet tidak ditemukan');
        }
        if ($jumlah < 10000) {
            throw new BisnisException('Penarikan minimal Rp10.000');
        }

        return DB::transaction(function () use ($user, $ewalletId, $jumlah) {
            $biaya = Hitung::biayaTarik();
            $wd = Withdrawal::create(['user_id' => $user->user_id, 'ewallet_id' => $ewalletId, 'jumlah' => $jumlah, 'biaya_admin' => $biaya]);
            $this->debit($user->user_id, 'PENARIKAN', $jumlah + $biaya, "Penarikan dana #{$wd->withdraw_id} (termasuk biaya admin)");

            return $wd;
        });
    }

    /**
     * Admin memproses penarikan (BERHASIL / GAGAL) atau pengguna membatalkannya (DIBATALKAN).
     * GAGAL & DIBATALKAN mengembalikan dana ke saldo.
     */
    public function prosesPenarikan(int $withdrawId, string $aksi, ?User $oleh = null): Withdrawal
    {
        if (!in_array($aksi, ['BERHASIL', 'GAGAL', 'DIBATALKAN'], true)) {
            throw new BisnisException('Aksi penarikan tidak valid');
        }

        return DB::transaction(function () use ($withdrawId, $aksi, $oleh) {
            $wd = Withdrawal::lockForUpdate()->find($withdrawId);
            if (!$wd) {
                throw new BisnisException('Data penarikan tidak ditemukan');
            }
            if ($wd->status !== 'DIPROSES') {
                throw new BisnisException('Penarikan ini sudah diproses');
            }

            $wd->update(['status' => $aksi, 'diproses_at' => now(), 'diproses_oleh' => $oleh?->user_id]);

            if ($aksi !== 'BERHASIL') {
                $this->kredit($wd->user_id, 'PENYESUAIAN', $wd->jumlah + $wd->biaya_admin, "Dana penarikan #{$wd->withdraw_id} dikembalikan (" . strtolower($aksi) . ')');
            }

            Notifikasi::kirim($wd->user_id,
                match ($aksi) { 'BERHASIL' => 'Penarikan dana berhasil', 'GAGAL' => 'Penarikan dana gagal', default => 'Penarikan dibatalkan' },
                "Penarikan #{$wd->withdraw_id} " . strtolower($aksi) . '.', 'PEMBAYARAN', $wd->withdraw_id);

            return $wd;
        });
    }
}
```

- `lockForUpdate()` mengunci baris dompet agar dua mutasi bersamaan tidak saling menimpa.
- Saldo negatif ditolak (`BisnisException`). Setiap mutasi menyimpan `saldo_sesudah`, sehingga riwayat dan saldo selalu cocok.
- Penarikan dana: USER mengajukan (`ajukanPenarikan`), ADMIN memproses (`prosesPenarikan` dari `Admin\PenarikanAdminController`); `GAGAL` dan `DIBATALKAN` mengembalikan dana.

### 8.4 Event model: nomor tiket, notifikasi chat dan tiket

Pengganti trigger database ada di model:

```php
protected static function booted(): void
{
    // nomor tiket otomatis: SRK-00001, SRK-00002, ...
    static::creating(function (SupportTicket $t) {
        if (!$t->nomor_tiket) {
            $t->nomor_tiket = 'SRK-' . str_pad((string) (((int) static::max('ticket_id')) + 1), 5, '0', STR_PAD_LEFT);
        }
    });
}
```

```php
protected static function booted(): void
{
    // balasan admin: tiket menjadi DIPROSES & ditangani admin tsb; pemilik diberi notifikasi. Balasan pemilik memberi tahu penangan.
    static::created(function (TicketReply $r) {
        $t = SupportTicket::find($r->ticket_id);
        $pembalas = User::with('role')->find($r->user_id);
        if ($pembalas->isAdmin()) {
            $t->update([
                'status' => $t->status === 'TERBUKA' ? 'DIPROSES' : $t->status,
                'assigned_cs_id' => $t->assigned_cs_id ?? $pembalas->user_id,
            ]);
            Notifikasi::kirim($t->user_id, 'Balasan tiket ' . $t->nomor_tiket, mb_substr($r->isi, 0, 120), 'TIKET', $t->ticket_id);
        } elseif ($t->assigned_cs_id) {
            Notifikasi::kirim($t->assigned_cs_id, 'Balasan baru di tiket ' . $t->nomor_tiket, mb_substr($r->isi, 0, 120), 'TIKET', $t->ticket_id);
        }
    });
}
```

```php
protected static function booted(): void
{
    // pesan baru: perbarui percakapan & beri tahu lawan bicara
    static::created(function (Message $m) {
        $c = Conversation::find($m->conversation_id);
        $c->update(['last_message_at' => now()]);
        $nama = User::find($m->sender_id)?->nama;
        Notifikasi::kirim($m->sender_id == $c->buyer_id ? $c->seller_id : $c->buyer_id, 'Pesan baru dari ' . $nama, mb_substr($m->isi_pesan, 0, 120), 'CHAT', $c->conversation_id);
    });
}
```

### 8.5 Ulasan dan rating

```php
public function beriUlasan(User $user, int $orderId, int $rating, ?string $komentar): Review
{
    if ($rating < 1 || $rating > 5) {
        throw new BisnisException('Rating harus antara 1 sampai 5 bintang');
    }

    return DB::transaction(function () use ($user, $orderId, $rating, $komentar) {
        $order = Order::find($orderId);
        if (!$order || !in_array((int) $user->user_id, [(int) $order->buyer_id, (int) $order->seller_id], true)) {
            throw new BisnisException('Pesanan tidak ditemukan');
        }
        if ($order->status !== 'SELESAI') {
            throw new BisnisException('Ulasan hanya dapat diberikan setelah transaksi selesai');
        }
        if (Review::where('order_id', $orderId)->where('reviewer_id', $user->user_id)->exists()) {
            throw new BisnisException('Anda sudah memberi ulasan untuk transaksi ini');
        }

        $dinilai = (int) $user->user_id === (int) $order->buyer_id ? $order->seller_id : $order->buyer_id;
        $review = Review::create(['order_id' => $orderId, 'reviewer_id' => $user->user_id, 'reviewee_id' => $dinilai, 'rating' => $rating, 'komentar' => $komentar]);

        // hitung ulang rating rata-rata pihak yang dinilai
        User::where('user_id', $dinilai)->update([
            'rating_rata' => round((float) Review::where('reviewee_id', $dinilai)->avg('rating'), 2),
            'jumlah_ulasan' => Review::where('reviewee_id', $dinilai)->count(),
        ]);
        Notifikasi::kirim($dinilai, 'Ulasan baru', "Anda menerima ulasan {$rating} bintang.", 'TRANSAKSI', $orderId);

        return $review;
    });
}
```

### 8.6 Pekerjaan berkala

```php
<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalReturn;
use App\Models\TradeInOffer;

/** Pekerjaan berkala (php artisan sirkula:tutup-kedaluwarsa): tagihan, penawaran, dan sewa terlambat. */
class KedaluwarsaService
{
    public function __construct(private PesananService $pesanan)
    {
    }

    public function jalankan(): array
    {
        $hasil = ['tagihan' => 0, 'order' => 0, 'penawaran' => 0, 'terlambat' => 0];

        $hasil['tagihan'] = Payment::where('status', 'PENDING')->where('kedaluwarsa_at', '<', now())->update(['status' => 'KEDALUWARSA']);

        $orders = Order::where('status', 'MENUNGGU_PEMBAYARAN')->where('created_at', '<', now()->subDay())
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'PENDING')->where('kedaluwarsa_at', '>=', now()))->get();
        foreach ($orders as $o) {
            $this->pesanan->refund($o, 'Pembayaran tidak dilakukan tepat waktu');
            $hasil['order']++;
        }

        $hasil['penawaran'] = TradeInOffer::where('status', 'MENUNGGU')->where('created_at', '<', now()->subDays(3))->update(['status' => 'KEDALUWARSA']);

        $terlambat = RentalReturn::with('orderItem.order')->whereIn('status', ['BERJALAN', 'TERLAMBAT'])->whereDate('jatuh_tempo', '<', today())->get();
        foreach ($terlambat as $rr) {
            if ($rr->status === 'BERJALAN') {
                $o = $rr->orderItem->order;
                Notifikasi::kirim($o->buyer_id, 'Sewa melewati jatuh tempo', "Barang pesanan {$o->kode_order} belum dikembalikan. Denda berjalan setiap hari.", 'TRANSAKSI', $o->order_id);
            }
            $rr->update(['status' => 'TERLAMBAT', 'hari_terlambat' => (int) \Carbon\Carbon::parse($rr->jatuh_tempo)->startOfDay()->diffInDays(today())]);
            $hasil['terlambat']++;
        }

        return $hasil;
    }
}
```

```php
<?php

use App\Services\KedaluwarsaService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Tutup tagihan kedaluwarsa, penawaran basi, dan tandai sewa terlambat.
Artisan::command('sirkula:tutup-kedaluwarsa', function (KedaluwarsaService $svc) {
    $h = $svc->jalankan();
    $this->info("Selesai: {$h['tagihan']} tagihan, {$h['order']} order, {$h['penawaran']} penawaran, {$h['terlambat']} sewa terlambat.");
})->purpose('Menutup tagihan/penawaran kedaluwarsa dan menandai sewa terlambat');

Schedule::command('sirkula:tutup-kedaluwarsa')->everyFiveMinutes();
```

Jalankan `php artisan schedule:work` (pengembangan) atau cron `* * * * * php artisan schedule:run` (server).

---

## 9. Laporan dengan Query Builder

Laporan memakai **Query Builder** dengan `join`, `joinSub`, `groupBy`, `COUNT`, dan `SUM` (halaman *Admin > Laporan*, grafik dashboard).

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * LAPORAN / REKAP dengan Query Builder (join, groupBy, fungsi agregat).
 * Hanya menghitung order berstatus SELESAI pada rentang tanggal.
 */
class LaporanService
{
    /** Basis: order SELESAI pada rentang tanggal. */
    private function dasar($dari, $sampai)
    {
        return DB::table('orders as o')->where('o.status', 'SELESAI')->whereDate('o.created_at', '>=', $dari)->whereDate('o.created_at', '<=', $sampai);
    }

    /** Rekap per jenis layanan (join subquery jenis layanan per order, groupBy, COUNT/SUM). */
    public function perLayanan($dari, $sampai): Collection
    {
        $jenis = DB::table('order_items')->selectRaw('order_id, MIN(tipe_layanan) as tipe_layanan')->groupBy('order_id');

        return $this->dasar($dari, $sampai)
            ->joinSub($jenis, 't', 't.order_id', '=', 'o.order_id')
            ->selectRaw('t.tipe_layanan, COUNT(*) as jumlah_order, SUM(o.subtotal) as total_subtotal, SUM(o.diskon_voucher) as total_diskon, SUM(o.biaya_layanan) as pendapatan_platform, SUM(o.total_bayar) as total_dibayar')
            ->groupBy('t.tipe_layanan')->orderByDesc('total_dibayar')->get();
    }

    /** Rekap per kategori barang (join order_items, listings, categories). */
    public function perKategori($dari, $sampai): Collection
    {
        return $this->dasar($dari, $sampai)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.order_id')
            ->join('listings as l', 'l.listing_id', '=', 'oi.listing_id')
            ->join('categories as c', 'c.category_id', '=', 'l.category_id')
            ->selectRaw('c.nama_kategori, COUNT(DISTINCT o.order_id) as jumlah_order, SUM(oi.jumlah) as jumlah_unit, SUM(oi.subtotal) as nilai')
            ->groupBy('c.category_id', 'c.nama_kategori')->orderByDesc('nilai')->get();
    }

    /** Penjual terbaik: total pendapatan (subtotal - potongan tukar tambah) dan jumlah transaksi. */
    public function topPenjual($dari, $sampai, int $limit = 5): Collection
    {
        return $this->dasar($dari, $sampai)
            ->join('users as u', 'u.user_id', '=', 'o.seller_id')
            ->selectRaw('u.nama, COUNT(*) as jumlah_order, SUM(o.subtotal - o.potongan_tukar_tambah) as pendapatan')
            ->groupBy('u.user_id', 'u.nama')->orderByDesc('pendapatan')->limit($limit)->get();
    }

    /** Nilai transaksi per bulan (untuk grafik dashboard). */
    public function perBulan(): Collection
    {
        return DB::table('orders')->where('status', 'SELESAI')
            ->selectRaw("to_char(created_at, 'YYYY-MM') as bulan, COUNT(*) as jumlah_order, SUM(total_bayar) as total_dibayar")
            ->groupByRaw("to_char(created_at, 'YYYY-MM')")->orderBy('bulan')->get();
    }
}
```

Catatan teknis:
- Order hanya satu jenis layanan, tetapi dapat punya banyak item. `perLayanan` menggabungkan subquery jenis layanan per order (`joinSub`) agar total order tidak terhitung ganda.
- `to_char(created_at, 'YYYY-MM')` adalah fungsi PostgreSQL (setara `DATE_FORMAT` di MySQL).
- Controller (`Admin\LaporanController`) memvalidasi rentang tanggal lalu mengirim tiga koleksi ke Blade.

---

## 10. Controller, Request, dan Routing

### 10.1 Basis controller: transaksi dan pesan kesalahan

```php
<?php

namespace App\Http\Controllers;

use App\Exceptions\BisnisException;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

abstract class Controller
{
    /** Pesan ramah dari error database. */
    protected function pesanDb(QueryException $e): string
    {
        $state = $e->errorInfo[0] ?? '';

        if (in_array($state, ['23000', '23503', '23505'], true)) {
            return 'Data tidak dapat diproses karena bentrok / masih dipakai oleh data lain.';
        }

        report($e);

        return 'Terjadi kesalahan pada database. Silakan coba lagi.';
    }

    /**
     * Jalankan operasi dalam transaksi database. Pelanggaran aturan bisnis (BisnisException)
     * ditampilkan apa adanya ke pengguna dan seluruh perubahan dibatalkan (rollback).
     */
    protected function aksi(Closure $fn, string $sukses, ?string $ke = null)
    {
        try {
            DB::transaction($fn);
        } catch (BisnisException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (QueryException $e) {
            return back()->withInput()->with('error', $this->pesanDb($e));
        }

        return ($ke ? redirect($ke) : back())->with('success', $sukses);
    }
}
```

Pola semua aksi tulis:

```php
return $this->aksi(function () use ($id, $request) {
    $this->svc->batalkan($request->user(), $id);
}, 'Pesanan dibatalkan.', route('pesanan.show', $id));
```

### 10.2 Katalog publik

```php
public function index(Request $request)
{
    $tipe = in_array($request->query('tipe'), ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true) ? $request->query('tipe') : null;
    $q = trim((string) $request->query('q', ''));
    $kategori = $request->query('kategori');
    $urut = $request->query('urut', 'terbaru');

    $listing = Listing::katalog()
        ->where('status', 'AKTIF')
        ->when($tipe, fn ($w) => $w->where('tipe_layanan', $tipe))
        ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('judul', 'ilike', "%{$q}%")->orWhere('merek', 'ilike', "%{$q}%")))
        ->when($kategori, fn ($w) => $w->whereHas('category', fn ($c) => $c->where('slug', $kategori)))
        ->when($urut === 'termurah', fn ($w) => $w->orderByRaw("CASE WHEN tipe_layanan = 'SEWA' THEN harga_sewa_per_hari ELSE harga END ASC"))
        ->when($urut === 'termahal', fn ($w) => $w->orderByRaw("CASE WHEN tipe_layanan = 'SEWA' THEN harga_sewa_per_hari ELSE harga END DESC"))
        ->when($urut === 'populer', fn ($w) => $w->orderByDesc('jumlah_dilihat'))
        ->when(!in_array($urut, ['termurah', 'termahal', 'populer'], true), fn ($w) => $w->orderByDesc('listing_id'))
        ->paginate(12)
        ->withQueryString();

    $kategoriList = Category::orderBy('nama_kategori')->get();

    return view('katalog.index', compact('listing', 'tipe', 'q', 'kategori', 'urut', 'kategoriList'));
}
```

`Listing::katalog()` memuat `seller`, `category`, `safezone`, dan `images`. Guest boleh membuka halaman ini; `show()` menyembunyikan listing selain AKTIF/TERJUAL/DISEWA dari Guest (404) kecuali pemiliknya atau admin.

### 10.3 Keranjang dan checkout

```php
public function checkout(Request $request)
{
    $data = $request->validate([
        'tipe' => 'required|in:PRELOVED,TUKAR_TAMBAH,SEWA',
        'voucher' => 'nullable|string|max:30',
        'safezone_id' => 'nullable|integer',
    ]);

    $orders = collect();
    $res = $this->aksi(function () use ($request, $data, &$orders) {
        $orders = $this->checkout->checkout($request->user(), $data['tipe'], $data['voucher'] ?? null, $data['safezone_id'] ?? null);
    }, 'Pesanan dibuat. Silakan selesaikan pembayaran.');

    if ($orders->isEmpty()) {
        return $res;
    }

    return redirect()->route('pesanan.bayar', $orders->first()->order_id)->with('success', $orders->count() > 1
        ? 'Pesanan dibuat (' . $orders->count() . ' penjual). Bayar pesanan pertama sekarang; sisanya ada di Riwayat Transaksi.'
        : 'Pesanan dibuat. Silakan pilih metode pembayaran.');
}
```

### 10.4 Dashboard per role

```php
public function index(Request $request, LaporanService $laporan)
{
    return $request->user()->isAdmin() ? $this->admin($laporan) : $this->pengguna($request);
}
```

ADMIN mendapat statistik platform (Query Builder); USER mendapat ringkasan pribadi (saldo, pesanan perlu dibayar atau ditanggapi, listing, notifikasi).

---

## 11. Tampilan Blade

- Semua halaman memakai layout `layouts/app.blade.php` (`@extends('layouts.app')`), tidak menyalin kerangka HTML.
- Navbar dan menu menyesuaikan peran: `layouts/partials/menu-role.blade.php` menampilkan menu Guest (Katalog, Masuk, Daftar), USER, atau ADMIN berdasarkan `auth()->user()->kodeRole()`. Menyembunyikan menu hanya kenyamanan; pembatasan nyata ada di middleware.
- Setiap formulir memuat `@csrf`.
- Partial `listing-card`, `page-title`, dan `flash` dipakai ulang. `App\Support\Fmt` memformat rupiah, tanggal, dan badge status.
- Halaman master memakai `old()`, `@error`, dan `$errors` agar pesan validasi tampil di samping isian.

---

## 12. Contoh Perhitungan Lengkap

Angka cocok dengan data seeder dan tes otomatis.

### 12.1 Preloved tanpa voucher (Rp1.000.000)
```
biaya layanan = MIN(MAX(ROUND(1.000.000 x 2%), 2.000), 20.000) = 20.000
total bayar   = 1.000.000 + 20.000 = 1.020.000      (escrow ditahan 1.020.000)
penjual       = +1.000.000 setelah barang lolos
```

### 12.2 Preloved dengan voucher `SIRKULA10` (buku Rp85.000)
```
diskon = MIN(ROUND(85.000 x 10%), 25.000) = 8.500
biaya  = MAX(1.700, 2.000) = 2.000
total  = 85.000 - 8.500 + 2.000 = 78.500           penjual = 85.000
```

### 12.3 Sewa 3 hari + deposit (tenda Rp50.000/hari, deposit Rp200.000)
```
subtotal = 50.000 x 3 = 150.000      biaya = 3.000      total = 150.000 + 3.000 + 200.000 = 353.000
lolos    : penjual +150.000, deposit 200.000 tetap ditahan
kembali tepat waktu & BAIK : penyewa +200.000
```

### 12.4 Sewa terlambat 2 hari (5 hari x 50.000 = 250.000, deposit 200.000, total 455.000)
```
denda  = MIN(2 x 50.000 x 1, 200.000) = 100.000
potong = MIN(200.000, 100.000 + 0) = 100.000
penyewa +100.000      penjual +250.000 (sewa) +100.000 (denda) = 350.000
```
`RUSAK_RINGAN` tanpa telat: potong 25% x 200.000 = 50.000, kembali 150.000. `HILANG`: seluruh deposit untuk penjual.

### 12.5 Tukar tambah (iPhone Rp9.850.000, barang pembeli dihargai Rp6.450.000)
```
selisih = 9.850.000 - 6.450.000 = 3.400.000
biaya   = MIN(MAX(68.000, 2.000), 20.000) = 20.000
total   = 3.400.000 + 20.000 = 3.420.000           penjual +3.400.000 tunai
```

---

## 13. Pengujian

Tes berjalan di PostgreSQL (`sirkula_test`, diatur di `phpunit.xml`) dengan `RefreshDatabase`: setiap tes dibungkus transaksi yang di-rollback.

| Berkas | Isi |
|---|---|
| `RbacTest` | Peran di tabel `roles`; Guest hanya membaca dan dialihkan ke login; USER 403 pada `/admin/*`; ADMIN 403 pada fitur pengguna; login/logout, akun suspend, registrasi + OTP + hash kata sandi, CSRF |
| `MasterDataTest` | CRUD lengkap M1, M2, M3; pesan validasi; pencarian; pagination; relasi Eloquent; **penghapusan master yang dipakai ditolak dengan pesan jelas** |
| `TransaksiTest` | T1 header-detail dan **rollback**, voucher, batal/refund, T3 lolos dan sengketa, T5 denda dan kondisi, T4 tukar tambah, penarikan USER ke ADMIN, rumus `Hitung` |
| `PengajuanListingTest` | T2: USER mengajukan, ADMIN setuju/tolak, alasan wajib, ajukan ulang, USER tidak boleh menyetujui |
| `HalamanDanLaporanTest` | Laporan Query Builder (angka agregat), seluruh halaman USER dan ADMIN dirender |

Contoh tes rollback:

```php
// voucher valid kodenya tetapi minimal belanja tidak terpenuhi -> exception setelah order dibuat -> ROLLBACK
$this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'PRELOVED', 'voucher' => 'MAHAL'])->assertSessionHas('error');
$this->assertDatabaseCount('orders', 0);
$this->assertDatabaseHas('listings', ['listing_id' => $l1, 'stok' => 3]);   // stok tidak berubah
```

Jalankan: `createdb -U postgres sirkula_test && php artisan test`.

---

## 14. Troubleshooting dan Panduan Pengembangan

| Gejala | Penyebab dan solusi |
|---|---|
| Login akun demo selalu "salah" | Database belum di-seed: `php artisan migrate:fresh --seed`; periksa `DB_*` di `.env` |
| `could not find driver` | Ekstensi `pdo_pgsql` belum aktif di `php.ini` |
| `null value in column "role_id"` saat membuat user | Tabel `roles` kosong: jalankan `php artisan db:seed --class=RoleSeeder` |
| Pesan merah berbahasa Indonesia setelah aksi | Itu `BisnisException` dari service; cari teksnya di `app/Services` untuk melihat syaratnya |
| `current transaction is aborted` (PostgreSQL) | Satu query SQL gagal di dalam transaksi; PostgreSQL membatalkan sisa transaksi. Perbaiki query pertama yang gagal (lihat `storage/logs/laravel.log`) |
| Pencarian tidak menemukan huruf besar/kecil | Gunakan `ilike` (PostgreSQL), bukan `like` |
| Tagihan tidak kedaluwarsa otomatis | Scheduler belum jalan: `php artisan schedule:work` |

**Menambah aturan bisnis baru:** letakkan di service (dalam `DB::transaction()`), lempar `BisnisException` untuk pelanggaran, panggil dari controller lewat `$this->aksi(...)`, lalu tambahkan tes pada `TransaksiTest`.
**Menambah halaman:** route di grup middleware yang sesuai, method controller, Blade `@extends('layouts.app')`, tautan di `menu-role.blade.php`, dan tes aksesnya di `RbacTest`.
