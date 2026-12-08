<?php

namespace App\Service;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthService
{
    /**
     * Create a new class instance.
     */

    protected function guard(){
        return Auth::guard('api');
    }

    public function register(array $data): array
    {
        $user = User::create([
            "name" => $data["name"],
            "email" => $data["email"],
            "password" => Hash::make($data["password"]),
        ]);

        $token = $this->guard()->login($user);

        return $this->tokenResponse($token);
    }

    public function login(array $credentials): ?array
    {
        $token = $this->guard()->attempt($credentials);

        if(!$token)
            return null;
            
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
