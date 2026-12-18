<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Create a new class instance.
     */
    protected function guard()
    {
        return Auth::guard('api');
    }

    public function register(array $data): array
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $user->settings()->create();

            return $user;
        });

        $token = $this->guard()->login($user);

        return $this->tokenResponse($token);
    }

    public function login(array $credentials): ?array
    {
        $token = $this->guard()->attempt($credentials);

        if (! $token) {
            throw new AuthenticationException('invalid credentials');
        }

        return $this->tokenResponse($token);
    }

    public function logout(): void
    {
        $this->guard()->logout();
    }

    public function refresh(): ?array
    {
        $token = $this->guard()->refresh();

        return $this->tokenResponse($token);
    }

    protected function tokenResponse(string $token): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->guard()->factory()->getTTL() * 60,
            'user' => $this->guard()->user(),
        ];
    }
}
