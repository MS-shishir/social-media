<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['type', 'name', 'avatar', 'is_locked'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withPivot('last_seen_at', 'is_admin')
            ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function unreadCount($userId)
    {
        // Try to find the user in the loaded collection or via query
        $user = $this->users->where('id', $userId)->first() ?? $this->users()->where('user_id', $userId)->first();

        if (!$user || !$user->pivot || !$user->pivot->last_seen_at) {
            return $this->messages()->count();
        }

        return $this->messages()
            ->where('created_at', '>', $user->pivot->last_seen_at)
            ->where('sender_id', '!=', $userId)
            ->count();
    }

    public function markAsRead($userId)
    {
        return $this->users()->where('user_id', $userId)->exists()
            ? $this->users()->updateExistingPivot($userId, ['last_seen_at' => now()])
            : null;
    }
}
