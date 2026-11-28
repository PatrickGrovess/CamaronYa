<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Contract;
use App\Models\JobOffer;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketplaceService
{
    public function createOffer(User $client, array $data): JobOffer
    {
        return $client->jobOffers()->create([...$data, 'status' => 'open'])->load(['category', 'client']);
    }

    public function apply(User $worker, JobOffer $offer, array $data): Application
    {
        try { return DB::transaction(function () use ($worker, $offer, $data) {
            $offer = JobOffer::query()->lockForUpdate()->findOrFail($offer->id);
            if ($offer->status !== 'open') throw ValidationException::withMessages(['offer' => 'Esta oferta ya no está disponible.']);
            if ($offer->client_id === $worker->id) throw ValidationException::withMessages(['offer' => 'No puedes postularte a tu propia oferta.']);
            return $offer->applications()->create(['worker_id' => $worker->id, 'message' => $data['message'], 'status' => 'pending'])->load('worker.workerProfile.category');
        }); }
        catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) throw ValidationException::withMessages(['offer' => 'Ya te postulaste a esta oferta.']);
            throw $e;
        }
    }

    public function acceptApplication(User $client, Application $application): Contract
    {
        return DB::transaction(function () use ($client, $application) {
            $offer = JobOffer::query()->lockForUpdate()->findOrFail($application->job_offer_id);
            if ($offer->client_id !== $client->id) abort(403);
            if ($offer->status !== 'open' || $application->status !== 'pending') throw ValidationException::withMessages(['application' => 'La oferta o postulación ya cambió de estado.']);
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->job_offer_id !== $offer->id || $application->status !== 'pending') throw ValidationException::withMessages(['application' => 'La postulación ya cambió de estado.']);
            $application->update(['status' => 'accepted']);
            $offer->applications()->whereKeyNot($application->id)->where('status', 'pending')->update(['status' => 'rejected']);
            $contract = Contract::create(['job_offer_id' => $offer->id, 'application_id' => $application->id, 'client_id' => $client->id,
                'worker_id' => $application->worker_id, 'agreed_amount' => $offer->budget, 'status' => 'assigned']);
            $offer->update(['status' => 'assigned']);
            $cents = (int) round(((float) $offer->budget) * 100);
            $clientFee = intdiv($cents * 8 + 50, 100);
            $workerFee = intdiv($cents * 4 + 50, 100);
            Payment::create(['contract_id' => $contract->id, 'amount' => number_format($cents / 100, 2, '.', ''),
                'client_fee' => number_format($clientFee / 100, 2, '.', ''), 'worker_fee' => number_format($workerFee / 100, 2, '.', ''),
                'platform_commission' => number_format(($clientFee + $workerFee) / 100, 2, '.', ''),
                'worker_amount' => number_format(($cents - $workerFee) / 100, 2, '.', ''), 'status' => 'simulated', 'mode' => 'demo']);
            return $contract->load(['offer.category', 'application.worker.workerProfile', 'client', 'worker', 'payment']);
        });
    }

    public function rejectApplication(User $client, Application $application): Application
    {
        return DB::transaction(function () use ($client, $application) {
            $offer = JobOffer::query()->lockForUpdate()->findOrFail($application->job_offer_id);
            if ($offer->client_id !== $client->id) abort(403);
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($offer->status !== 'open' || $application->status !== 'pending') throw ValidationException::withMessages(['application' => 'Esta postulación ya no puede rechazarse.']);
            $application->update(['status' => 'rejected']);
            return $application->load(['offer.category', 'worker.workerProfile.category']);
        });
    }

    public function withdrawApplication(User $worker, Application $application): Application
    {
        return DB::transaction(function () use ($worker, $application) {
            $offer = JobOffer::query()->lockForUpdate()->findOrFail($application->job_offer_id);
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->worker_id !== $worker->id) abort(403);
            if ($offer->status !== 'open' || $application->status !== 'pending') throw ValidationException::withMessages(['application' => 'Solo puedes retirar postulaciones pendientes de ofertas disponibles.']);
            $application->update(['status' => 'withdrawn']);
            return $application->load(['offer.category', 'worker.workerProfile.category']);
        });
    }

    public function cancelOffer(User $actor, JobOffer $offer): JobOffer
    {
        return DB::transaction(function () use ($actor, $offer) {
            $offer = JobOffer::query()->lockForUpdate()->findOrFail($offer->id);
            if ($actor->role !== 'admin' && $offer->client_id !== $actor->id) abort(403);
            if ($offer->status !== 'open') throw ValidationException::withMessages(['status' => 'Solo se pueden cancelar ofertas disponibles.']);
            $offer->update(['status' => 'cancelled']);
            return $offer->load('category');
        });
    }

    public function startContract(User $worker, Contract $contract): Contract
    {
        return DB::transaction(function () use ($worker, $contract) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            if ($contract->worker_id !== $worker->id) abort(403);
            if ($contract->status !== 'assigned') throw ValidationException::withMessages(['status' => 'Solo una contratación asignada puede iniciarse.']);
            $contract->update(['status' => 'in_progress']); $contract->offer()->update(['status' => 'in_progress']);
            return $contract->load(['offer.category', 'client', 'worker', 'payment']);
        });
    }

    public function submitCompletion(User $worker, Contract $contract): Contract
    {
        return DB::transaction(function () use ($worker, $contract) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            if ($contract->worker_id !== $worker->id) abort(403);
            if ($contract->status !== 'in_progress') throw ValidationException::withMessages(['status' => 'El trabajo debe estar en curso antes de marcarlo como realizado.']);
            $contract->update(['status' => 'awaiting_confirmation']);
            return $contract->load(['offer.category', 'client', 'worker', 'payment']);
        });
    }

    public function confirmCompletion(User $client, Contract $contract): Contract
    {
        return DB::transaction(function () use ($client, $contract) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            if ($contract->client_id !== $client->id) abort(403);
            if ($contract->status !== 'awaiting_confirmation') throw ValidationException::withMessages(['status' => 'El profesional debe marcar primero el trabajo como realizado.']);
            $contract->update(['status' => 'completed', 'completed_at' => now()]);
            $contract->offer()->update(['status' => 'completed']);
            return $contract->load(['offer.category', 'client', 'worker', 'payment', 'review']);
        });
    }

    public function review(User $client, Contract $contract, array $data): Review
    {
        return DB::transaction(function () use ($client, $contract, $data) {
            $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
            if ($contract->client_id !== $client->id) abort(403);
            if ($contract->status !== 'completed') throw ValidationException::withMessages(['contract' => 'Solo puedes calificar un servicio finalizado.']);
            if ($contract->review()->exists()) throw ValidationException::withMessages(['contract' => 'Este servicio ya fue calificado.']);
            return $contract->review()->create([...$data, 'reviewer_id' => $client->id, 'reviewed_user_id' => $contract->worker_id]);
        });
    }
}
