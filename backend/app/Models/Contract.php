<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    protected $fillable = ['job_offer_id', 'application_id', 'client_id', 'worker_id', 'agreed_amount', 'status', 'completed_at'];
    protected function casts(): array { return ['agreed_amount' => 'decimal:2', 'completed_at' => 'datetime']; }
    public function offer() { return $this->belongsTo(JobOffer::class, 'job_offer_id'); }
    public function application() { return $this->belongsTo(Application::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function worker() { return $this->belongsTo(User::class, 'worker_id'); }
    public function review() { return $this->hasOne(Review::class); }
    public function payment() { return $this->hasOne(Payment::class); }
}
