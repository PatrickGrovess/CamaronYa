<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function register(array $data): User
    {
        $user = User::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'phone' => $data['phone'] ?? null, 'password' => $data['password']]);
        $user->forceFill(['role' => $data['role'], 'status' => 'active'])->save();
        if ($user->role === 'worker') $user->workerProfile()->create([]);
        Auth::login($user);
        request()->session()->regenerate();
        return $user->load('workerProfile.category');
    }

    public function login(array $data): ?User
    {
        if (! Auth::attempt(['email' => mb_strtolower($data['email']), 'password' => $data['password'], 'status' => 'active'], $data['remember'] ?? false)) return null;
        request()->session()->regenerate();
        return Auth::user();
    }
}
