<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobOfferRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\JobOfferResource;
use App\Models\Application;
use App\Models\JobOffer;
use App\Repositories\MarketplaceRepository;
use App\Services\MarketplaceService;
use Illuminate\Http\Request;

class JobOfferController extends Controller
{
    public function __construct(private MarketplaceRepository $repository, private MarketplaceService $service) {}
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'province' => ['nullable', 'string', 'max:80'], 'min_budget' => ['nullable', 'numeric', 'min:0'], 'max_budget' => ['nullable', 'numeric', 'min:0']]);
        return JobOfferResource::collection($this->repository->publicOffers($filters)->paginate(12)->withQueryString());
    }
    public function show(JobOffer $jobOffer)
    {
        $this->authorize('view', $jobOffer);
        return new JobOfferResource($jobOffer->load(['category', 'client:id,name'])->loadCount('applications'));
    }
    public function store(StoreJobOfferRequest $request)
    {
        $offer = $this->service->createOffer($request->user(), $request->validated());
        return (new JobOfferResource($offer))->response()->setStatusCode(201);
    }
    public function mine(Request $request)
    {
        $offers = $request->user()->jobOffers()->with(['category', 'contract'])->withCount('applications')->latest()->paginate(12);
        return JobOfferResource::collection($offers);
    }
    public function update(StoreJobOfferRequest $request, JobOffer $jobOffer)
    {
        $this->authorize('update', $jobOffer); $jobOffer->update($request->validated());
        return new JobOfferResource($jobOffer->fresh(['category', 'client:id,name']));
    }
    public function destroy(JobOffer $jobOffer)
    {
        $this->authorize('delete', $jobOffer); $jobOffer->delete();
        return response()->json(['message' => 'Oferta eliminada.']);
    }
    public function cancel(JobOffer $jobOffer)
    {
        $this->authorize('update', $jobOffer);
        return new JobOfferResource($this->service->cancelOffer(auth()->user(), $jobOffer));
    }
    public function applications(JobOffer $jobOffer)
    {
        abort_unless(auth()->user()->role === 'admin' || $jobOffer->client_id === auth()->id(), 403);
        $items = $jobOffer->applications()->with(['worker.workerProfile.category'])->latest()->paginate(12);
        return ApplicationResource::collection($items);
    }
}
