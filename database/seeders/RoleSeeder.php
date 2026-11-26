<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/** Peran RBAC. Guest = pengunjung yang belum login (tidak disimpan di tabel). */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::updateOrCreate(['kode' => 'ADMIN'], ['nama' => 'Admin (Pengelola)', 'deskripsi' => 'Role 1: mengelola data master, moderasi listing, penarikan dana, tiket, dan laporan']);
        Role::updateOrCreate(['kode' => 'USER'], ['nama' => 'Pengguna', 'deskripsi' => 'Role 2: pembeli sekaligus penjual (keranjang, pesanan, listing, dompet, chat)']);
    }
}
