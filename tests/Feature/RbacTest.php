<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SiapkanData;
use Tests\TestCase;

/** RBAC: Guest, Role 1 (ADMIN), Role 2 (USER) - dibaca dari tabel roles, dibatasi middleware di server. */
class RbacTest extends TestCase
{
    use RefreshDatabase, SiapkanData;

    public function test_role_disimpan_di_tabel_roles_dan_relasi_ke_users(): void
    {
        $u = $this->buatUser('USER');
        $this->assertDatabaseHas('roles', ['kode' => 'USER']);
        $this->assertDatabaseHas('users', ['user_id' => $u->user_id, 'role_id' => $this->role('USER')]);
        $this->assertSame('USER', $u->role->kode);
        $this->assertTrue($this->buatUser('ADMIN')->isAdmin());
    }

    public function test_guest_hanya_membaca_halaman_publik(): void
    {
        $penjual = $this->buatUser();
        $lid = $this->buatListing($penjual);

        // publik
        $this->get('/katalog')->assertOk()->assertSee('Masuk')->assertSee('Daftar');
        $this->get("/katalog/{$lid}")->assertOk()->assertSee('Masuk untuk Membeli');
        $this->get("/penjual/{$penjual->user_id}")->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/')->assertRedirect('/katalog');

        // guest tidak bisa menulis / membuka halaman terproteksi -> dialihkan ke login
        foreach (['/dashboard', '/keranjang', '/pesanan', '/listing-saya', '/dompet', '/chat', '/tiket', '/profil', '/admin/user', '/admin/kategori', '/admin/laporan'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/keranjang', ['listing_id' => $lid])->assertRedirect('/login');
        $this->post("/katalog/{$lid}/tawar", [])->assertRedirect('/login');
        $this->post('/admin/kategori', ['nama_kategori' => 'X'])->assertRedirect('/login');
    }

    public function test_listing_draft_tidak_terlihat_guest(): void
    {
        $lid = $this->buatListing($this->buatUser(), 'PRELOVED', ['status' => 'DRAFT']);
        $this->get("/katalog/{$lid}")->assertNotFound();
    }

    public function test_role_user_tidak_dapat_membuka_fitur_admin(): void
    {
        $user = $this->buatUser();
        foreach (['/admin/user', '/admin/kategori', '/admin/kategori/create', '/admin/safezone', '/admin/voucher', '/admin/listing', '/admin/pengajuan', '/admin/pesanan', '/admin/penarikan', '/admin/laporan'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->post('/admin/kategori', ['nama_kategori' => 'Siluman'])->assertForbidden();
        $this->actingAs($user)->delete('/admin/kategori/1')->assertForbidden();
        $this->assertDatabaseMissing('categories', ['nama_kategori' => 'Siluman']);

        foreach (['/dashboard', '/katalog', '/keranjang', '/pesanan', '/listing-saya', '/dompet', '/chat', '/tiket', '/profil', '/notifikasi'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_role_admin_tidak_dapat_membuka_fitur_pengguna_tetapi_semua_halaman_admin_terbuka(): void
    {
        $admin = $this->admin();
        foreach (['/keranjang', '/pesanan', '/listing-saya', '/dompet', '/chat'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
        foreach (['/dashboard', '/admin/user', '/admin/kategori', '/admin/kategori/create', '/admin/safezone', '/admin/safezone/create', '/admin/voucher', '/admin/listing',
                  '/admin/pengajuan', '/admin/pesanan', '/admin/penarikan', '/admin/laporan', '/tiket', '/katalog', '/profil'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_login_logout_dan_akun_tidak_aktif(): void
    {
        $this->post('/login', ['email' => $this->admin()->email, 'password' => 'password123'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->assertGuest();

        $u = $this->buatUser();
        $this->post('/login', ['email' => $u->email, 'password' => 'salahsalah'])->assertSessionHas('error');
        $this->assertGuest();

        $u->forceFill(['status_akun' => 'SUSPEND'])->save();
        $this->post('/login', ['email' => $u->email, 'password' => 'password123'])->assertSessionHas('error');
        $this->assertGuest();

        Mail::fake();
        $u->forceFill(['status_akun' => 'AKTIF', 'email_verified_at' => null])->save();
        $this->post('/login', ['email' => $u->email, 'password' => 'password123'])->assertRedirect(route('otp', ['id' => $u->user_id]));
    }

    public function test_registrasi_membuat_role_user_dompet_keranjang_dan_kata_sandi_ter_hash(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);   // roles diisi RoleSeeder pada instalasi nyata
        Mail::fake();
        $this->post('/register', [
            'nama' => 'Pengguna Baru', 'email' => 'baru@example.test', 'no_whatsapp' => '081299998888', 'kota' => 'Surabaya',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'setuju' => 1,
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame('USER', $user->role->kode);          // pendaftar publik selalu Role 2
        $this->assertNotSame('rahasia123', $user->password_hash);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia123', $user->password_hash));
        $this->assertDatabaseHas('wallets', ['user_id' => $user->user_id]);
        $this->assertDatabaseHas('carts', ['user_id' => $user->user_id]);

        $token = DB::table('otps')->where('identifier', 'baru@example.test')->latest('id')->value('token');
        $this->post("/otp/{$user->user_id}", array_combine(['first', 'second', 'third', 'fourth', 'fifth', 'sixth'], str_split((string) $token)))->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_validasi_registrasi_dan_csrf(): void
    {
        $this->post('/register', ['nama' => '', 'email' => 'bukan-email', 'no_whatsapp' => '123', 'password' => '123', 'password_confirmation' => '456'])
            ->assertSessionHasErrors(['nama', 'email', 'no_whatsapp', 'password', 'kota', 'setuju']);

        // middleware CSRF aktif di luar lingkungan testing: setiap form memuat token
        $this->get('/login')->assertSee('name="_token"', false);
    }

    public function test_admin_mengubah_role_dan_status_pengguna(): void
    {
        $admin = $this->admin();
        $u = $this->buatUser();
        $this->actingAs($admin)->put("/admin/user/{$u->user_id}", ['role_id' => $this->role('ADMIN'), 'status_akun' => 'SUSPEND'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['user_id' => $u->user_id, 'role_id' => $this->role('ADMIN'), 'status_akun' => 'SUSPEND']);
        $this->actingAs($admin)->put("/admin/user/{$admin->user_id}", ['role_id' => $this->role('USER'), 'status_akun' => 'AKTIF'])->assertSessionHas('error');
    }
}
