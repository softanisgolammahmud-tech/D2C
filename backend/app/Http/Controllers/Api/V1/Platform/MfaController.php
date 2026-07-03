<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Security\Services\MfaChallengeService;
use App\Domain\Security\Services\PlatformTwoFactorService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\ConfirmMfaRequest;
use App\Http\Requests\Platform\DisableMfaRequest;
use App\Http\Requests\Platform\VerifyMfaRequest;
use App\Http\Resources\UserResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MfaController extends Controller
{
    public function __construct(
        private readonly PlatformTwoFactorService $twoFactorService,
        private readonly MfaChallengeService $challengeService,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function verify(VerifyMfaRequest $request): JsonResponse
    {
        $user = $this->challengeService->resolveUser($request->validated('mfa_token'));

        if ($user === null) {
            return ApiResponse::error('Invalid or expired MFA session', 422);
        }

        if (! $this->twoFactorService->verifyCode($user, $request->validated('code'))) {
            $this->activityLogWriter->write(
                $request,
                'platform.auth.mfa.verify.failed',
                $user,
                null,
                $user,
            );

            return ApiResponse::error('Invalid MFA code', 422);
        }

        $this->challengeService->forget($request->validated('mfa_token'));
        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('platform-api')->plainTextToken;
        $this->activityLogWriter->write($request, 'platform.auth.login', $user, null, $user);

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'Login successful');
    }

    public function enable(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = $this->twoFactorService->generateSecret();
        $this->twoFactorService->storePendingSecret($user, $secret);

        return ApiResponse::success([
            'secret' => $secret,
            'otpauth_url' => $this->twoFactorService->getOtpAuthUrl($user, $secret),
        ], 'Scan the QR code or enter the secret in your authenticator app');
    }

    public function confirm(ConfirmMfaRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->twoFactorService->verifyCode($user, $request->validated('code'))) {
            return ApiResponse::error('Invalid MFA code', 422);
        }

        $this->twoFactorService->confirm($user);
        $this->activityLogWriter->write($request, 'platform.auth.mfa.enable', $user, null, $user);

        return ApiResponse::success([
            'mfa_enabled' => true,
        ], 'Two-factor authentication enabled');
    }

    public function disable(DisableMfaRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->validated('password'), $user->password)) {
            return ApiResponse::error('Invalid password', 422);
        }

        if (! $this->twoFactorService->verifyCode($user, $request->validated('code'))) {
            $this->activityLogWriter->write(
                $request,
                'platform.auth.mfa.disable.failed',
                $user,
                null,
                $user,
            );

            return ApiResponse::error('Invalid MFA code', 422);
        }

        $this->twoFactorService->disable($user);
        $this->activityLogWriter->write($request, 'platform.auth.mfa.disable', $user, null, $user);

        return ApiResponse::success([
            'mfa_enabled' => false,
        ], 'Two-factor authentication disabled');
    }
}
