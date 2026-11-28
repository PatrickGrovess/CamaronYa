<?php

namespace App\Policies;

use App\Models\JobOffer;
use App\Models\User;

class JobOfferPolicy
{
    public function view(User $user, JobOffer $offer): bool { return $user->role === 'admin' || $offer->client_id === $user->id || $offer->status === 'open'; }
    public function update(User $user, JobOffer $offer): bool { return $user->role === 'admin' || ($user->role === 'client' && $offer->client_id === $user->id && $offer->status === 'open'); }
    public function delete(User $user, JobOffer $offer): bool { return $user->role === 'admin' || ($user->role === 'client' && $offer->client_id === $user->id && $offer->status === 'open' && $offer->applications()->doesntExist()); }
}
