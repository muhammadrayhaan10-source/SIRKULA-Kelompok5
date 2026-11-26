<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model
{
    protected $table = 'ticket_replies';
    protected $primaryKey = 'reply_id';
    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'isi',
    ];

    public function user() { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function ticket() { return $this->belongsTo(SupportTicket::class, 'ticket_id', 'ticket_id'); }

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
}
