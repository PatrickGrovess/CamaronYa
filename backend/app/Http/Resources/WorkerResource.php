<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->resource;
        return ['id' => $profile->id, 'user_id' => $profile->user_id, 'name' => $profile->user?->name,
            'category' => $profile->category ? ['id' => $profile->category->id, 'name' => $profile->category->name, 'icon' => $profile->category->icon] : null,
            'biography' => $profile->biography, 'experience_years' => $profile->experience_years, 'province' => $profile->province,
            'location' => $profile->location, 'hourly_rate' => $profile->hourly_rate, 'is_verified' => $profile->is_verified,
            'availability' => $profile->availability, 'average_rating' => round($profile->average_rating, 1), 'reviews_count' => $profile->reviews_count];
    }
}
