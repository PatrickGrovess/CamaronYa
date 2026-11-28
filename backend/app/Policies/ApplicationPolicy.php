<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->role === 'admin' || $application->worker_id === $user->id || $application->offer->client_id === $user->id;
    }
}
