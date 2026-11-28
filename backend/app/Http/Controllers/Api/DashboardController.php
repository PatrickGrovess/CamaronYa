<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\ContractResource;
use App\Http\Resources\JobOfferResource;
use App\Models\Application;
use App\Models\Contract;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'admin') return response()->json(['data' => ['role' => 'admin', 'stats' => app(AdminController::class)->statsData(), 'recent_offers' => JobOfferResource::collection(\App\Models\JobOffer::with('category')->latest()->limit(5)->get())]]);
        if ($user->role === 'client') {
            $offers = $user->jobOffers()->with(['category', 'contract'])->withCount('applications')->latest()->limit(5)->get();
            $contracts = Contract::with(['offer.category', 'worker', 'payment', 'review'])->where('client_id', $user->id)->latest()->limit(5)->get();
            return response()->json(['data' => ['role' => 'client', 'stats' => ['offers' => $user->jobOffers()->count(), 'open_offers' => $user->jobOffers()->where('status', 'open')->count(),
                'applications' => Application::whereHas('offer', fn ($q) => $q->where('client_id', $user->id))->count(), 'active_contracts' => $user->clientContracts()->whereIn('status', ['assigned', 'in_progress', 'awaiting_confirmation'])->count()],
                'recent_offers' => JobOfferResource::collection($offers), 'contracts' => ContractResource::collection($contracts)]]);
        }
        $applications = $user->applications()->with(['offer.category', 'worker.workerProfile.category'])->latest()->limit(5)->get();
        $contracts = Contract::with(['offer.category', 'client', 'payment', 'review'])->where('worker_id', $user->id)->latest()->limit(5)->get();
        return response()->json(['data' => ['role' => 'worker', 'stats' => ['applications' => $user->applications()->count(), 'pending_applications' => $user->applications()->where('status', 'pending')->count(),
            'assigned_jobs' => $user->workerContracts()->whereIn('status', ['assigned', 'in_progress', 'awaiting_confirmation'])->count(), 'completed_jobs' => $user->workerContracts()->where('status', 'completed')->count()],
            'applications_list' => ApplicationResource::collection($applications), 'contracts' => ContractResource::collection($contracts)]]);
    }
}
