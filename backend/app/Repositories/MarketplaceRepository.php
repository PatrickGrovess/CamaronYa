<?php

namespace App\Repositories;

use App\Models\Category;
use App\Models\JobOffer;
use App\Models\WorkerProfile;
use Illuminate\Database\Eloquent\Builder;

class MarketplaceRepository
{
    public function publicOffers(array $filters = []): Builder
    {
        return JobOffer::query()->with(['category:id,name,slug,icon', 'client:id,name'])->where('status', 'open')
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn ($s) => $s->where('title', 'like', "%$term%")->orWhere('description', 'like', "%$term%")))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['province'] ?? null, fn (Builder $q, $province) => $q->where('province', $province))
            ->when($filters['min_budget'] ?? null, fn (Builder $q, $amount) => $q->where('budget', '>=', $amount))
            ->when($filters['max_budget'] ?? null, fn (Builder $q, $amount) => $q->where('budget', '<=', $amount))
            ->latest();
    }

    public function featuredWorkers(int $limit = 6)
    {
        return WorkerProfile::query()->with(['user:id,name', 'category:id,name,icon'])
            ->where('availability', true)->whereHas('user', fn (Builder $q) => $q->where('status', 'active'))
            ->whereNotNull('category_id')->orderByDesc('is_verified')->latest()->limit($limit)->get();
    }

    public function publicWorkers(array $filters = []): Builder
    {
        return WorkerProfile::query()->with(['user:id,name', 'category:id,name,slug,icon'])->where('availability', true)
            ->whereNotNull('category_id')->whereHas('user', fn (Builder $q) => $q->where('status', 'active'))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['province'] ?? null, fn (Builder $q, $province) => $q->where('province', $province))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn (Builder $s) => $s->where('biography', 'like', "%$term%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%$term%"))
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', "%$term%"))))
            ->orderByDesc('is_verified')->latest();
    }

    public function activeCategories() { return Category::query()->where('is_active', true)->orderBy('name')->get(); }
}
