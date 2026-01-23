<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Events\MessageSent;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'content',
        'attachment',
        'read_at',
        'type',
        'status',
        'uuid',
        'priority'
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'status' => 'string', // Adjust if using enum object
            'priority' => 'string',
        ];
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function getAttachmentAttribute($value)
    {
        if (!$value) return null;
        if (str_starts_with($value, 'http')) return $value; // Already a URL
        return asset('storage/' . $value);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
