<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Platform\Actions\UpsertPlanAction;
use App\Domain\Platform\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StorePlanRequest;
use App\Http\Requests\Platform\UpdatePlanRequest;
use App\Http\Resources\PlanResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(
        private readonly UpsertPlanAction $upsertPlanAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Plan::class);

        $plans = Plan::query()
            ->withCount('subscriptions')
            ->orderBy('price_minor')
            ->get();

        return ApiResponse::success(['plans' => PlanResource::collection($plans)]);
    }

    public function store(StorePlanRequest $request): JsonResponse
    {
        $plan = $this->upsertPlanAction->create($request->validated());

        $this->activityLogWriter->write(
            $request,
            'platform.plan.create',
            $request->user(),
            null,
            $plan,
            ['slug' => $plan->slug],
        );

        return ApiResponse::success(new PlanResource($plan), 'Plan created', 201);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): JsonResponse
    {
        $updated = $this->upsertPlanAction->update($plan, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'platform.plan.update',
            $request->user(),
            null,
            $updated,
            ['changes' => array_keys($request->validated())],
        );

        return ApiResponse::success(new PlanResource($updated), 'Plan updated');
    }
}
