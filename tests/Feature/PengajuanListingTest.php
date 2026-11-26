<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanData;
use Tests\TestCase;

/** T2 - Pengajuan listing: alur status dua role (USER mengajukan, ADMIN menyetujui / menolak). */
class PengajuanListingTest extends TestCase
{
    use RefreshDatabase, SiapkanData;

    private function listingBaru($penjual, string $aksi = 'AJUKAN'): Listing
    {
        $this->actingAs($penjual)->post('/listing-saya', [
            'tipe_layanan' => 'PRELOVED', 'judul' => 'Barang Pengajuan ' . uniqid(), 'category_id' => $this->kategoriId(), 'kondisi' => 'BAIK',
            'stok' => 1, 'aksi_simpan' => $aksi, 'harga' => 50000,
        ])->assertSessionHasNoErrors();

        return Listing::where('seller_id', $penjual->user_id)->latest('listing_id')->firstOrFail();
    }

    public function test_alur_pengajuan_disetujui_admin_dan_listing_tayang(): void
    {
        $penjual = $this->buatUser();
        $admin = $this->admin();
        $l = $this->listingBaru($penjual);

        $this->assertSame('DIAJUKAN', $l->status);
        $p = DB::table('pengajuan_listing')->where('listing_id', $l->listing_id)->first();
        $this->assertSame('MENUNGGU', $p->status);
        $this->assertEquals($penjual->user_id, $p->diajukan_oleh);                          // pelaku Role 2
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->user_id, 'judul' => 'Pengajuan listing baru']);
        $this->actingAs($this->buatUser())->get("/katalog/{$l->listing_id}")->assertNotFound();   // belum tayang untuk pengguna lain

        $this->actingAs($penjual)->post("/admin/pengajuan/{$p->pengajuan_id}", ['keputusan' => 'SETUJU'])->assertForbidden();   // user tidak boleh menyetujui
        $this->actingAs($admin)->get('/admin/pengajuan')->assertOk()->assertSee($l->judul);
        $this->actingAs($admin)->post("/admin/pengajuan/{$p->pengajuan_id}", ['keputusan' => 'SETUJU'])->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_listing', ['pengajuan_id' => $p->pengajuan_id, 'status' => 'DISETUJUI', 'ditinjau_oleh' => $admin->user_id]);   // pelaku Role 1
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'status' => 'AKTIF']);       // status master berubah
        $this->assertDatabaseHas('notifications', ['user_id' => $penjual->user_id, 'judul' => 'Listing disetujui']);
        auth()->logout();
        $this->get("/katalog/{$l->listing_id}")->assertOk();                                               // kini publik (Guest pun bisa)
        $this->actingAs($admin)->post("/admin/pengajuan/{$p->pengajuan_id}", ['keputusan' => 'TOLAK', 'catatan_admin' => 'x'])->assertSessionHas('error');   // sudah ditinjau
    }

    public function test_penolakan_wajib_alasan_dan_listing_dapat_diajukan_ulang(): void
    {
        $penjual = $this->buatUser();
        $admin = $this->admin();
        $l = $this->listingBaru($penjual);
        $p = DB::table('pengajuan_listing')->where('listing_id', $l->listing_id)->first();

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->pengajuan_id}", ['keputusan' => 'TOLAK'])->assertSessionHas('error');
        $this->actingAs($admin)->post("/admin/pengajuan/{$p->pengajuan_id}", ['keputusan' => 'TOLAK', 'catatan_admin' => 'Foto kurang jelas'])->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'status' => 'DITOLAK']);
        $this->actingAs($penjual)->get('/dashboard')->assertOk()->assertSee('Foto kurang jelas');

        $this->actingAs($penjual)->post("/listing-saya/{$l->listing_id}/ajukan")->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'status' => 'DIAJUKAN']);
        $this->assertSame(2, DB::table('pengajuan_listing')->where('listing_id', $l->listing_id)->count());
        $this->actingAs($penjual)->post("/listing-saya/{$l->listing_id}/ajukan")->assertSessionHas('error');   // sudah diajukan
        $this->actingAs($penjual)->delete("/listing-saya/{$l->listing_id}")->assertSessionHas('error');         // sedang ditinjau
    }

    public function test_draft_dapat_diajukan_belakangan_dan_aktif_nonaktif(): void
    {
        $penjual = $this->buatUser();
        $admin = $this->admin();
        $l = $this->listingBaru($penjual, 'DRAFT');
        $this->assertSame('DRAFT', $l->status);
        $this->actingAs($penjual)->patch("/listing-saya/{$l->listing_id}/status")->assertSessionHas('error');   // draft tidak bisa diaktifkan sendiri

        $this->actingAs($penjual)->post("/listing-saya/{$l->listing_id}/ajukan")->assertSessionHas('success');
        $pid = DB::table('pengajuan_listing')->value('pengajuan_id');
        $this->actingAs($admin)->post("/admin/pengajuan/{$pid}", ['keputusan' => 'SETUJU']);

        $this->actingAs($penjual)->patch("/listing-saya/{$l->listing_id}/status")->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'status' => 'NONAKTIF']);
        $this->actingAs($penjual)->patch("/listing-saya/{$l->listing_id}/status")->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'status' => 'AKTIF']);
    }
}
