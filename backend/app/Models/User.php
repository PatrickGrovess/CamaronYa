<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function workerProfile() { return $this->hasOne(WorkerProfile::class); }
    public function jobOffers() { return $this->hasMany(JobOffer::class, 'client_id'); }
    public function applications() { return $this->hasMany(Application::class, 'worker_id'); }
    public function clientContracts() { return $this->hasMany(Contract::class, 'client_id'); }
    public function workerContracts() { return $this->hasMany(Contract::class, 'worker_id'); }
    public function reviewsWritten() { return $this->hasMany(Review::class, 'reviewer_id'); }
    public function reviewsReceived() { return $this->hasMany(Review::class, 'reviewed_user_id'); }
    public function isRole(string $role): bool { return $this->role === $role; }
}
