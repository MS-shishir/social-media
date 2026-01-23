<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use SoftDeletes;

    // protected $fillable = ['user_id', 'content', 'images', 'video', 'privacy', 'visibility', 'original_post_id'];
    protected $guarded = [];

    protected $casts = [
        'images' => 'array',
        'is_hidden' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function topics()
    {
        return $this->belongsToMany(Topic::class, 'post_topics');
    }

    public function interactions()
    {
        return $this->hasMany(PostInteraction::class);
    }

    public function originalPost()
    {
        return $this->belongsTo(Post::class, 'original_post_id');
    }

    public function reposts()
    {
        return $this->hasMany(Post::class, 'original_post_id');
    }

    public function repostedBy()
    {
        return $this->belongsToMany(User::class, 'reposts', 'post_id', 'user_id')->withTimestamps();
    }

    public function savedBy()
    {
        return $this->belongsToMany(User::class, 'saved_posts', 'post_id', 'user_id')->withTimestamps();
    }

    protected $appends = ['is_liked', 'likes_count', 'trending_score', 'is_reposted', 'is_saved', 'total_comments_count'];

    public function getTrendingScoreAttribute()
    {
        // This will be typically loaded or computed, 
        // for now returning 0 or checking relation if we want to store it on DB later
        // Ideally we fetch this from Redis or a transient property
        return $this->attributes['trending_score'] ?? 0;
    }

    public function getIsLikedAttribute()
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            return false;
        }

        // Check if the relation is already loaded to avoid N+1
        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('user_id', \Illuminate\Support\Facades\Auth::id());
        }

        // Fallback query (should generally be avoided by eager loading)
        return $this->likes()->where('user_id', \Illuminate\Support\Facades\Auth::id())->exists();
    }

    public function getLikesCountAttribute()
    {
        if ($this->relationLoaded('likes')) {
            return $this->likes->count();
        }
        return $this->likes()->count();
    }

    public function getIsRepostedAttribute()
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            return false;
        }
        return $this->repostedBy()->where('user_id', \Illuminate\Support\Facades\Auth::id())->exists();
    }

    public function getIsSavedAttribute()
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            return false;
        }
        return $this->savedBy()->where('user_id', \Illuminate\Support\Facades\Auth::id())->exists();
    }

    public function getTotalCommentsCountAttribute()
    {
        // Recursively count all comments including nested replies from database
        $countReplies = function ($commentId) use (&$countReplies) {
            $replies = \App\Models\Comment::where('parent_id', $commentId)->get();
            $count = $replies->count();

            foreach ($replies as $reply) {
                $count += $countReplies($reply->id);
            }

            return $count;
        };

        // Get top-level comments for this post
        $topLevelComments = $this->comments()->whereNull('parent_id')->get();
        $totalCount = $topLevelComments->count();

        // Add all nested replies
        foreach ($topLevelComments as $comment) {
            $totalCount += $countReplies($comment->id);
        }

        return $totalCount;
    }
}
