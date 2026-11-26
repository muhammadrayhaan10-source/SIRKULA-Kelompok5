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
