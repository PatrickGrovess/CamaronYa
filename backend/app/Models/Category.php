<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'icon', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function workerProfiles() { return $this->hasMany(WorkerProfile::class); }
    public function jobOffers() { return $this->hasMany(JobOffer::class); }
}
