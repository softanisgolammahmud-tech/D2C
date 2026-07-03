<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\LoginRequest;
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
    ) {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('email', $request->validated('email'))
            ->where('user_type', 'merchant')
            ->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            $this->activityLogWriter->write(
                $request,
                'merchant.auth.login.failed',
                null,
                null,
                null,
                ['email' => mb_strtolower((string) $request->validated('email'))],
            );

            return ApiResponse::error('Invalid credentials', 422);
        }

        $hasMerchants = $user->merchants()->exists();
        $hasActiveMerchant = $user->merchants()
            ->where('merchants.status', '!=', 'suspended')
            ->exists();

        if ($hasMerchants && ! $hasActiveMerchant) {
            $this->activityLogWriter->write(
                $request,
                'merchant.auth.login.blocked',
                $user,
                null,
                $user,
                ['reason' => 'merchant_suspended'],
            );

            return ApiResponse::error('Merchant account suspended', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('merchant-api')->plainTextToken;
        $merchantId = $user->merchants()->value('merchants.id');

        $this->activityLogWriter->write(
            $request,
            'merchant.auth.login',
            $user,
            $merchantId === null ? null : (int) $merchantId,
            $user,
        );

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user->load('merchants')),
        ], 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource(
            $request->user()->load('merchants.stores')
        ));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Logged out');
    }
}
