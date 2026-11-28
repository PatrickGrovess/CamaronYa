<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Contract;
use App\Models\Review;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::query()->with(['reviewer:id,name', 'reviewedUser:id,name', 'contract.offer:id,title'])
            ->when($request->query('user_id'), fn ($q, $id) => $q->where('reviewed_user_id', $id))->latest()->paginate(12);
        return response()->json($reviews);
    }
    public function store(StoreReviewRequest $request, Contract $contract)
    {
        abort_unless($request->user()->role === 'client', 403);
        $review = app(\App\Services\MarketplaceService::class)->review($request->user(), $contract, $request->validated());
        return response()->json(['data' => ['id' => $review->id, 'rating' => $review->rating, 'comment' => $review->comment]], 201);
    }
}
