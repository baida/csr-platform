<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\SsoExchangeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['token' => $token], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        if (!Auth::attempt($request->validated())) {
            Log::warning('Login failed', [
                'email' => $request->validated('email'),
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        /** @var User $user */
        $user = Auth::user();
        Log::info('User logged in', ['user_id' => $user->id]);
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['token' => $token]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function ssoExchange(SsoExchangeRequest $request): JsonResponse
    {
        /** @var string $email */
        $email = $request->validated('email');
        /** @var string $name */
        $name = $request->validated('name');
        /** @var array<string> $roles */
        $roles = $request->validated('roles', []);

        $role = in_array('admin', $roles, true) ? UserRole::Admin : UserRole::Employee;

        $user = User::firstOrNew(['email' => $email]);

        $user->name = $name;
        $user->role = $role;
        if (!$user->exists) {
            $user->password = Hash::make(Str::random(64));
        }

        Log::info('SSO exchange completed', [
            'user_id' => $user->id,
            'jit_provisioned' => $user->wasRecentlyCreated,
            'role' => $user->role->value,
        ]);

        $user->save();

        $token = $user->createToken('sso-token')->plainTextToken;

        return response()->json(['token' => $token]);
    }
}
