<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\ContractResource;
use App\Http\Resources\JobOfferResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkerResource;
use App\Models\Application;
use App\Models\Contract;
use App\Models\JobOffer;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function statsData(): array
    {
        $start = now()->startOfMonth()->subMonths(5);
        $periodExpression = DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
        $monthlyUsers = User::query()->selectRaw("$periodExpression as period, COUNT(*) total")->where('created_at', '>=', $start)->groupBy('period')->get()->keyBy('period');
        $monthlyOffers = JobOffer::query()->selectRaw("$periodExpression as period, COUNT(*) total")->where('created_at', '>=', $start)->groupBy('period')->get()->keyBy('period');
        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $date = $start->copy()->addMonths($i); $key = $date->format('Y-m');
            $months[] = ['label' => ucfirst($date->locale('es')->translatedFormat('M')), 'users' => (int) ($monthlyUsers[$key]->total ?? 0), 'offers' => (int) ($monthlyOffers[$key]->total ?? 0)];
        }
        return ['users' => User::count(), 'workers' => User::where('role', 'worker')->count(), 'clients' => User::where('role', 'client')->count(),
            'offers' => JobOffer::count(), 'available_offers' => JobOffer::where('status', 'open')->count(), 'completed_jobs' => Contract::where('status', 'completed')->count(),
            'applications' => Application::count(), 'active_contracts' => Contract::whereIn('status', ['assigned', 'in_progress', 'awaiting_confirmation'])->count(), 'months' => $months];
    }
    public function stats() { return response()->json(['data' => $this->statsData()]); }
    public function users(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'in:admin,client,worker'], 'status' => ['nullable', 'in:active,suspended']]);
        $items = User::query()->with('workerProfile.category')->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($s) => $s->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))->latest()->paginate(15);
        return UserResource::collection($items);
    }
    public function storeUser(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'unique:users,email'], 'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:admin,client,worker'], 'password' => ['required', 'string', 'min:8']]);
        $user = User::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'phone' => $data['phone'] ?? null, 'password' => Hash::make($data['password'])]);
        $user->forceFill(['role' => $data['role']])->save();
        if ($user->role === 'worker') $user->workerProfile()->create([]);
        return (new UserResource($user))->response()->setStatusCode(201);
    }
    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:120'], 'email' => ['sometimes', 'email', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'], 'role' => ['sometimes', 'in:admin,client,worker'], 'status' => ['sometimes', 'in:active,suspended'], 'password' => ['sometimes', 'string', 'min:8']]);
        if (isset($data['email'])) $data['email'] = mb_strtolower($data['email']);
        if (isset($data['password'])) $data['password'] = Hash::make($data['password']);
        $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone', 'password'])))->save();
        $user->forceFill(array_intersect_key($data, array_flip(['role', 'status'])))->save();
        if ($user->role === 'worker') $user->workerProfile()->firstOrCreate([]);
        return new UserResource($user->fresh());
    }
    public function deleteUser(User $user)
    {
        abort_if($user->is(auth()->user()), 422, 'No puedes eliminar tu propia cuenta desde este panel.');
        $hasRelations = $user->workerProfile()->exists() || $user->jobOffers()->exists() || $user->applications()->exists() || $user->clientContracts()->exists()
            || $user->workerContracts()->exists() || $user->reviewsWritten()->exists() || $user->reviewsReceived()->exists();
        if ($hasRelations) { $user->forceFill(['status' => 'suspended'])->save(); return response()->json(['message' => 'La cuenta tiene historial y se suspendió para conservar la integridad de los registros.']); }
        $user->delete(); return response()->json(['message' => 'Usuario eliminado.']);
    }
    public function verifyWorker(Request $request, User $user)
    {
        abort_unless($user->role === 'worker', 404); $data = $request->validate(['is_verified' => ['required', 'boolean']]);
        $profile = $user->workerProfile()->firstOrCreate([]); $profile->forceFill(['is_verified' => $data['is_verified']])->save();
        return new WorkerResource($profile->fresh(['user', 'category']));
    }
    public function offers(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:open,assigned,in_progress,completed,cancelled'], 'category_id' => ['nullable', 'integer']]);
        $items = JobOffer::with(['category', 'client:id,name'])->withCount('applications')->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%$term%"))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))->latest()->paginate(15);
        return JobOfferResource::collection($items);
    }
    public function updateOffer(Request $request, JobOffer $jobOffer)
    {
        $data = $request->validate(['title' => ['sometimes', 'string', 'max:150'], 'description' => ['sometimes', 'string', 'min:25'], 'category_id' => ['sometimes', 'exists:categories,id'],
            'province' => ['sometimes', 'string', 'max:80'], 'location' => ['sometimes', 'string', 'max:120'], 'budget' => ['sometimes', 'numeric', 'min:1'],
            'scheduled_date' => ['sometimes', 'date'], 'requirements' => ['nullable', 'string'], 'status' => ['sometimes', 'in:open,cancelled']]);
        if ($jobOffer->status !== 'open' && collect(array_keys($data))->contains(fn ($key) => $key !== 'status')) abort(422, 'Solo las ofertas disponibles pueden editarse.');
        if (($data['status'] ?? null) === 'open' && $jobOffer->status !== 'open') abort(422, 'Una oferta cancelada no puede reabrirse desde este panel.');
        $jobOffer->update($data); return new JobOfferResource($jobOffer->fresh(['category', 'client'])->loadCount('applications'));
    }
    public function deleteOffer(JobOffer $jobOffer)
    {
        if ($jobOffer->applications()->exists() || $jobOffer->contract()->exists()) { $jobOffer->update(['status' => 'cancelled']); return response()->json(['message' => 'La oferta tiene historial y fue cancelada.']); }
        $jobOffer->delete(); return response()->json(['message' => 'Oferta eliminada.']);
    }
    public function applications() { return ApplicationResource::collection(Application::with(['offer.category', 'worker.workerProfile.category'])->latest()->paginate(15)); }
    public function contracts() { return ContractResource::collection(Contract::with(['offer.category', 'client', 'worker.workerProfile.category', 'payment', 'review'])->latest()->paginate(15)); }
    public function reviews() { return response()->json(Review::with(['reviewer:id,name', 'reviewedUser:id,name', 'contract.offer:id,title'])->latest()->paginate(15)); }
    public function payments() { return response()->json(Payment::with(['contract.offer:id,title', 'contract.client:id,name', 'contract.worker:id,name'])->latest()->paginate(15)); }
}
