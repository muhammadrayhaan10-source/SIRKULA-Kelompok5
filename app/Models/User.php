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
