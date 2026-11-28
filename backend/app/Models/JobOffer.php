<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobOffer extends Model
{
    protected $fillable = ['category_id', 'title', 'description', 'province', 'location', 'budget', 'scheduled_date', 'requirements', 'status'];
    protected function casts(): array { return ['budget' => 'decimal:2', 'scheduled_date' => 'date']; }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function applications() { return $this->hasMany(Application::class); }
    public function contract() { return $this->hasOne(Contract::class); }
}
