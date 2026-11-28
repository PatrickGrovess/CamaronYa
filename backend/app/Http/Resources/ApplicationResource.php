<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'message' => $this->message, 'status' => $this->status, 'created_at' => $this->created_at,
            'offer' => $this->whenLoaded('offer', fn () => new JobOfferResource($this->offer)),
            'worker' => $this->whenLoaded('worker', fn () => ['id' => $this->worker->id, 'name' => $this->worker->name,
                'profile' => $this->worker->workerProfile ? new WorkerResource($this->worker->workerProfile) : null])];
    }
}
