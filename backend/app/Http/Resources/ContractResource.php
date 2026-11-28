<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContractResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'status' => $this->status, 'agreed_amount' => $this->agreed_amount, 'completed_at' => $this->completed_at,
            'offer' => $this->whenLoaded('offer', fn () => new JobOfferResource($this->offer)),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'worker' => $this->whenLoaded('worker', fn () => ['id' => $this->worker->id, 'name' => $this->worker->name,
                'profile' => $this->worker->workerProfile ? new WorkerResource($this->worker->workerProfile) : null]),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? ['amount' => $this->payment->amount,
                'client_fee' => $this->payment->client_fee, 'worker_fee' => $this->payment->worker_fee, 'platform_commission' => $this->payment->platform_commission,
                'worker_amount' => $this->payment->worker_amount, 'status' => $this->payment->status, 'mode' => $this->payment->mode] : null),
            'review' => $this->whenLoaded('review', fn () => $this->review ? ['rating' => $this->review->rating, 'comment' => $this->review->comment] : null)];
    }
}
