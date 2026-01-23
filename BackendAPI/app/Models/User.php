<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Friendship;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'avatar',
        'cover',
        'cover_photo',
        'bio',
        'job_title',
        'website',
        'is_verified',
        'is_private',
        'email_verified_at',
        'profile_views',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_private' => 'boolean',
            'profile_views' => 'integer',
        ];
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function sentFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'sender_id');
    }

    public function receivedFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'receiver_id');
    }

    public function friends()
    {
        return $this->hasMany(Friendship::class, 'sender_id')->where('status', 'accepted')
            ->union($this->hasMany(Friendship::class, 'receiver_id')->where('status', 'accepted'));
    }

    public function getFriendIds()
    {
        return $this->friends()
            ->get()
            ->toBase()
            ->map(function ($friendship) {
                return $friendship->sender_id === $this->id ? $friendship->receiver_id : $friendship->sender_id;
            });
    }

    public function isFriendWith($userId)
    {
        if ($userId instanceof User) {
            $userId = $userId->id;
        }

        return Friendship::where(function ($q) use ($userId) { // Using Friendship directly as it is in same namespace
            $q->where('sender_id', $this->id)->where('receiver_id', $userId);
        })
            ->orWhere(function ($q) use ($userId) {
                $q->where('sender_id', $userId)->where('receiver_id', $this->id);
            })
            ->where('status', 'accepted')
            ->exists();
    }

    public function stories()
    {
        return $this->hasMany(Story::class);
    }

    public function profileViews()
    {
        return $this->hasMany(ProfileView::class);
    }

    public function interests()
    {
        return $this->hasMany(UserInterest::class);
    }

    public function interactions()
    {
        return $this->hasMany(PostInteraction::class);
    }

    public function savedPosts()
    {
        return $this->belongsToMany(Post::class, 'saved_posts')->withTimestamps();
    }

    public function reposts()
    {
        return $this->hasMany(Post::class)->whereNotNull('original_post_id');
    }

    public function privatePosts()
    {
        return $this->hasMany(Post::class)->where('privacy', 'only_me');
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')
            ->withPivot('last_seen_at')
            ->withTimestamps();
    }
}
