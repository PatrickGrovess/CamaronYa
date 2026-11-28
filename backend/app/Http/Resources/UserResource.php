<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $private = $request->user()?->role === 'admin' || $request->user()?->is($this->resource);
        return ['id' => $this->id, 'name' => $this->name, 'role' => $this->role, 'status' => $this->status,
            'email' => $this->when($private, $this->email), 'phone' => $this->when($private, $this->phone),
            'worker_profile' => $this->when($private && $this->relationLoaded('workerProfile') && $this->workerProfile, fn () => new WorkerResource($this->workerProfile)), 'created_at' => $this->created_at];
    }
}
