<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'description' => $this->description, 'province' => $this->province,
            'location' => $this->location, 'budget' => $this->budget, 'scheduled_date' => $this->scheduled_date?->toDateString(),
            'requirements' => $this->requirements, 'status' => $this->status, 'created_at' => $this->created_at,
            'category' => $this->whenLoaded('category', fn () => new CategoryResource($this->category)),
            'client' => $this->whenLoaded('client', fn () => ['id' => $this->client->id, 'name' => $this->client->name]),
            'applications_count' => $this->whenCounted('applications'), 'my_application' => $this->when(isset($this->my_application), $this->my_application),
            'contract' => $this->whenLoaded('contract', fn () => $this->contract ? ['id' => $this->contract->id, 'status' => $this->contract->status] : null)];
    }
}
