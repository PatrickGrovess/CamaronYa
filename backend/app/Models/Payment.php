<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['contract_id', 'amount', 'client_fee', 'worker_fee', 'platform_commission', 'worker_amount', 'status', 'mode'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'client_fee' => 'decimal:2', 'worker_fee' => 'decimal:2', 'platform_commission' => 'decimal:2', 'worker_amount' => 'decimal:2']; }
    public function contract() { return $this->belongsTo(Contract::class); }
}
