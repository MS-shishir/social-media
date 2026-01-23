<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Comment extends Model
{
    protected $fillable = ['user_id', 'post_id', 'content', 'parent_id', 'is_hidden'];

    protected $with = ['user']; // Always load user
    protected $appends = ['is_liked', 'likes_count'];

    protected $casts = [
        'is_hidden' => 'boolean',
    ];

    // Recursive scope to load replies
    public function scopeWithReplies($query)
    {
        $query->with([
            'replies' => function ($q) {
                $q->with('user')->withCount('likes');
            },
            'replies.replies' => function ($q) {
                $q->with('user')->withCount('likes');
            },
            'replies.replies.replies' => function ($q) {
                $q->with('user')->withCount('likes');
            }
        ]);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function getIsLikedAttribute()
    {
        if (!Auth::check()) {
            return false;
        }

        // Check if the relation is already loaded to avoid N+1
        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('user_id', Auth::id());
        }

        // Fallback query
        return $this->likes()->where('user_id', Auth::id())->exists();
    }

    public function getLikesCountAttribute()
    {
        if ($this->relationLoaded('likes')) {
            return $this->likes->count();
        }
        return $this->likes()->count();
    }
}
