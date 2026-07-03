<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Security\Services\MfaChallengeService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly ActivityLogWriter $activityLogWriter,
        private readonly MfaChallengeService $challengeService,
    ) {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->validated('email'))
            ->where('user_type', 'platform')
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            $this->activityLogWriter->write(
                $request,
                'platform.auth.login.failed',
                null,
                null,
                null,
                ['email' => mb_strtolower((string) $request->validated('email'))],
            );

            return ApiResponse::error('Invalid credentials', 422);
        }

        if ($user->hasTwoFactorEnabled()) {
            $mfaToken = $this->challengeService->create($user);
            $this->activityLogWriter->write($request, 'platform.auth.mfa.challenge', $user, null, $user);

            return ApiResponse::success([
                'mfa_required' => true,
                'mfa_token' => $mfaToken,
            ], 'MFA verification required');
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('platform-api')->plainTextToken;
        $this->activityLogWriter->write($request, 'platform.auth.login', $user, null, $user);

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Logged out');
    }
}
