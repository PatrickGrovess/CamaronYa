<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContractResource;
use App\Models\Contract;
use App\Services\MarketplaceService;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    public function __construct(private MarketplaceService $service) {}
    public function index(Request $request)
    {
        $query = Contract::query()->with(['offer.category', 'client', 'worker.workerProfile.category', 'payment', 'review'])->latest();
        if ($request->user()->role === 'client') $query->where('client_id', $request->user()->id);
        elseif ($request->user()->role === 'worker') $query->where('worker_id', $request->user()->id);
        return ContractResource::collection($query->paginate(12));
    }
    public function start(Contract $contract)
    {
        abort_unless(auth()->user()->role === 'worker', 403);
        return new ContractResource($this->service->startContract(auth()->user(), $contract));
    }
    public function complete(Contract $contract)
    {
        abort_unless(auth()->user()->role === 'worker', 403);
        return new ContractResource($this->service->submitCompletion(auth()->user(), $contract));
    }
    public function confirm(Contract $contract)
    {
        abort_unless(auth()->user()->role === 'client', 403);
        return new ContractResource($this->service->confirmCompletion(auth()->user(), $contract));
    }
}
