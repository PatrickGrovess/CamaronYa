<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\JobOfferResource;
use App\Http\Resources\WorkerResource;
use App\Models\User;
use App\Repositories\MarketplaceRepository;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function __construct(private MarketplaceRepository $repository) {}
    public function home()
    {
        return response()->json(['data' => ['categories' => CategoryResource::collection($this->repository->activeCategories()),
            'workers' => WorkerResource::collection($this->repository->featuredWorkers()),
            'offers' => JobOfferResource::collection($this->repository->publicOffers()->limit(6)->get())]]);
    }
    public function categories() { return CategoryResource::collection($this->repository->activeCategories()); }
    public function workers(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'category_id' => ['nullable', 'integer'], 'province' => ['nullable', 'string', 'max:80']]);
        return WorkerResource::collection($this->repository->publicWorkers($filters)->paginate(12)->withQueryString());
    }
    public function worker(User $user)
    {
        abort_unless($user->role === 'worker' && $user->status === 'active', 404);
        return new WorkerResource($user->workerProfile()->with(['user:id,name', 'category:id,name,icon'])->firstOrFail());
    }
}
