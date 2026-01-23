<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Story extends Model
{
    protected $fillable = ['user_id', 'media_url', 'media_type', 'caption', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function views()
    {
        return $this->hasMany(\App\Models\StoryView::class);
    }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    // Get list of users who viewed this story
    public function getViewersAttribute()
    {
        return $this->views()->with('viewer')->get()->pluck('viewer');
    }

    // Check if current user has viewed this story
    public function getIsViewedByAttribute()
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            return false;
        }
        return $this->views()->where('viewer_id', \Illuminate\Support\Facades\Auth::id())->exists();
    }
}
