<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $table = 'support_tickets';
    protected $primaryKey = 'ticket_id';
    public $timestamps = false;

    protected $fillable = [
        'nomor_tiket',
        'kategori',
        'user_id',
        'order_id',
        'assigned_cs_id',
        'subjek',
        'deskripsi',
        'prioritas',
        'status',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    public function replies() { return $this->hasMany(TicketReply::class, 'ticket_id', 'ticket_id')->orderBy('reply_id'); }
    public function user() { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function penangan() { return $this->belongsTo(User::class, 'assigned_cs_id', 'user_id'); }
    public function order() { return $this->belongsTo(Order::class, 'order_id', 'order_id'); }

    public function getNamaUserAttribute(): ?string { return $this->user?->nama; }
    public function getNamaCsAttribute(): ?string { return $this->penangan?->nama; }
    public function getKodeOrderAttribute(): ?string { return $this->order?->kode_order; }
    public function getJumlahBalasanAttribute(): int { return $this->replies_count ?? $this->replies()->count(); }

    protected static function booted(): void
    {
        // nomor tiket otomatis: SRK-00001, SRK-00002, ...
        static::creating(function (SupportTicket $t) {
            if (!$t->nomor_tiket) {
                $t->nomor_tiket = 'SRK-' . str_pad((string) (((int) static::max('ticket_id')) + 1), 5, '0', STR_PAD_LEFT);
            }
        });
    }
}
