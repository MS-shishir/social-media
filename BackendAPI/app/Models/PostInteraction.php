<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostInteraction extends Model
{
    protected $fillable = ['user_id', 'post_id', 'type', 'weight', 'metadata'];

    protected $casts = [
        'metadata' => 'array',
        'weight' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
