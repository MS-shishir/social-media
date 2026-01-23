<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class ProfileView extends Model
{
    use HasFactory, Prunable;

    protected $fillable = ['user_id', 'viewer_id', 'interaction_count', 'last_viewed_at'];

    protected $casts = [
        'last_viewed_at' => 'datetime',
    ];

    public function prunable()
    {
        return static::where('last_viewed_at', '<=', now()->subDays(7));
    }

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
