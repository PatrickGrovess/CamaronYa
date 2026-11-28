<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkerProfile extends Model
{
    protected $fillable = ['category_id', 'biography', 'experience_years', 'province', 'location', 'hourly_rate', 'availability'];
    protected function casts(): array { return ['hourly_rate' => 'decimal:2', 'is_verified' => 'boolean', 'availability' => 'boolean']; }
    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function getAverageRatingAttribute(): float { return (float) ($this->user?->reviewsReceived()->avg('rating') ?? 0); }
    public function getReviewsCountAttribute(): int { return (int) ($this->user?->reviewsReceived()->count() ?? 0); }
}
