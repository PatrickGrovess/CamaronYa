<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $fillable = ['job_offer_id', 'worker_id', 'message', 'status'];
    public function offer() { return $this->belongsTo(JobOffer::class, 'job_offer_id'); }
    public function worker() { return $this->belongsTo(User::class, 'worker_id'); }
    public function contract() { return $this->hasOne(Contract::class); }
}
