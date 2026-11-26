<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'messages';
    protected $primaryKey = 'message_id';
    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'isi_pesan',
        'is_dibaca',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'is_dibaca' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function sender() { return $this->belongsTo(User::class, 'sender_id', 'user_id'); }
    public function conversation() { return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id'); }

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
}
