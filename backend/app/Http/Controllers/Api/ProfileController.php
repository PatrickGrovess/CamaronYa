<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkerResource;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load(['workerProfile.category', 'workerProfile.user.reviewsReceived']);
        return response()->json(['data' => ['user' => new UserResource($user), 'profile' => $user->workerProfile ? new WorkerResource($user->workerProfile) : null]]);
    }
    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user(); $data = $request->validated();
        if (array_key_exists('name', $data) || array_key_exists('phone', $data)) $user->update(array_intersect_key($data, array_flip(['name', 'phone'])));
        if ($user->role === 'worker') {
            $profile = $user->workerProfile()->firstOrCreate([], []);
            $profile->update(array_intersect_key($data, array_flip(['category_id', 'biography', 'experience_years', 'province', 'location', 'hourly_rate', 'availability'])));
        }
        return $this->show($request);
    }
}
