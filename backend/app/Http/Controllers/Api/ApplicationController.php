<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\JobOffer;
use App\Services\MarketplaceService;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private MarketplaceService $service) {}
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Application::query()->with(['offer.category', 'worker.workerProfile.category'])->latest();
        if ($user->role === 'worker') $query->where('worker_id', $user->id);
        elseif ($user->role === 'client') $query->whereHas('offer', fn ($q) => $q->where('client_id', $user->id));
        return ApplicationResource::collection($query->paginate(12));
    }
    public function store(StoreApplicationRequest $request, JobOffer $jobOffer)
    {
        abort_unless($request->user()->role === 'worker', 403);
        return (new ApplicationResource($this->service->apply($request->user(), $jobOffer, $request->validated())))->response()->setStatusCode(201);
    }
    public function show(Application $application)
    {
        $this->authorize('view', $application);
        return new ApplicationResource($application->load(['offer.category', 'worker.workerProfile.category']));
    }
    public function accept(Application $application)
    {
        abort_unless(auth()->user()->role === 'client', 403);
        return response()->json(['data' => new \App\Http\Resources\ContractResource($this->service->acceptApplication(auth()->user(), $application))], 201);
    }
    public function reject(Application $application)
    {
        abort_unless(auth()->user()->role === 'client', 403);
        return new ApplicationResource($this->service->rejectApplication(auth()->user(), $application));
    }
    public function withdraw(Application $application)
    {
        abort_unless(auth()->user()->role === 'worker', 403);
        return new ApplicationResource($this->service->withdrawApplication(auth()->user(), $application));
    }
}
