<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Team\Actions\AcceptTeamInviteAction;
use App\Domain\Team\Actions\InviteTeamMemberAction;
use App\Domain\Team\Actions\RemoveTeamMemberAction;
use App\Domain\Team\Actions\RevokeTeamInviteAction;
use App\Domain\Team\Models\TeamInvite;
use App\Domain\Team\Repositories\TeamRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Team\AcceptTeamInviteRequest;
use App\Http\Requests\Merchant\Team\InviteTeamMemberRequest;
use App\Http\Resources\TeamInviteResource;
use App\Http\Resources\TeamMemberResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamRepository $teamRepository,
        private readonly InviteTeamMemberAction $inviteTeamMemberAction,
        private readonly RevokeTeamInviteAction $revokeTeamInviteAction,
        private readonly RemoveTeamMemberAction $removeTeamMemberAction,
        private readonly AcceptTeamInviteAction $acceptTeamInviteAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', TeamInvite::class);

        $merchantId = MerchantContext::id($request);

        return ApiResponse::success([
            'members' => TeamMemberResource::collection(
                $this->teamRepository->membersForMerchant($merchantId),
            ),
            'invites' => TeamInviteResource::collection(
                $this->teamRepository->pendingInvitesForMerchant($merchantId),
            ),
        ]);
    }

    public function invite(InviteTeamMemberRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $invite = $this->inviteTeamMemberAction->execute(
            $merchantId,
            $request->user(),
            $request->validated(),
        );

        $this->activityLogWriter->write(
            $request,
            'merchant.team.invite',
            $request->user(),
            $merchantId,
            $invite,
            ['email' => $invite->email, 'role' => $invite->role->value],
        );

        return ApiResponse::success(new TeamInviteResource($invite), 'Invite sent', 201);
    }

    public function revokeInvite(Request $request, TeamInvite $invite): JsonResponse
    {
        $this->authorize('revokeInvite', $invite);

        $invite = TeamInvite::query()
            ->where('merchant_id', MerchantContext::id($request))
            ->whereKey($invite->id)
            ->firstOrFail();

        $this->revokeTeamInviteAction->execute($invite);

        $this->activityLogWriter->write(
            $request,
            'merchant.team.invite.revoke',
            $request->user(),
            $invite->merchant_id,
            $invite,
            ['email' => $invite->email],
        );

        return ApiResponse::success(null, 'Invite revoked');
    }

    public function removeMember(Request $request, int $userId): JsonResponse
    {
        $this->authorize('removeMember', TeamInvite::class);

        $merchantId = MerchantContext::id($request);
        $this->removeTeamMemberAction->execute($merchantId, $userId);

        $this->activityLogWriter->write(
            $request,
            'merchant.team.remove',
            $request->user(),
            $merchantId,
            null,
            ['user_id' => $userId],
        );

        return ApiResponse::success(null, 'Team member removed');
    }

    public function accept(AcceptTeamInviteRequest $request): JsonResponse
    {
        $user = $this->acceptTeamInviteAction->execute(
            (string) $request->validated('token'),
            $request->validated(),
        );

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 'Invite accepted');
    }
}
