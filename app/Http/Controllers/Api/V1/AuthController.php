<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * POST /api/v1/login — resolve {identifier, password}, issue a Sanctum
     * token scoped to the user's role, and (optionally) store the device token.
     * The only way into the app; there is no registration endpoint.
     */
    public function login(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->authenticate(
            $request->validated('identifier'),
            $request->validated('password'),
        );

        if ($token = $request->validated('fcm_token')) {
            $user->forceFill(['fcm_token' => $token])->save();
        }

        $plainTextToken = $user->createToken(
            name: 'mobile',
            abilities: [$user->role->value],
            expiresAt: now()->addDays(30),
        )->plainTextToken;

        return response()->json([
            'token' => $plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * GET /api/v1/me — the authenticated user's profile.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * POST /api/v1/logout — revoke only the token used for this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
