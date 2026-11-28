<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}
    public function register(RegisterRequest $request)
    {
        $user = $this->auth->register($request->validated());
        return (new UserResource($user))->response()->setStatusCode(201);
    }
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['sometimes', 'boolean']]);
        $user = $this->auth->login($data);
        if (! $user) throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
        return (new UserResource($user))->response();
    }
    public function me(Request $request) { return (new UserResource($request->user()->load('workerProfile.category')))->response(); }
    public function logout(Request $request)
    {
        Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return response()->json(['message' => 'Sesión cerrada.']);
    }
}
