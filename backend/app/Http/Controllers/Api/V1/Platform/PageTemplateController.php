<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Funnel\Models\PageTemplate;
use App\Domain\Platform\Actions\UpsertPageTemplateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StorePageTemplateRequest;
use App\Http\Requests\Platform\UpdatePageTemplateRequest;
use App\Http\Resources\PlatformPageTemplateResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageTemplateController extends Controller
{
    public function __construct(
        private readonly UpsertPageTemplateAction $upsertPageTemplateAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PageTemplate::class);

        $templates = PageTemplate::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return ApiResponse::success([
            'templates' => PlatformPageTemplateResource::collection($templates),
        ]);
    }

    public function store(StorePageTemplateRequest $request): JsonResponse
    {
        $template = $this->upsertPageTemplateAction->create($request->validated());

        $this->activityLogWriter->write(
            $request,
            'platform.template.create',
            $request->user(),
            null,
            $template,
            ['key' => $template->key],
        );

        return ApiResponse::success(
            new PlatformPageTemplateResource($template),
            'Template created',
            201,
        );
    }

    public function update(UpdatePageTemplateRequest $request, PageTemplate $template): JsonResponse
    {
        $updated = $this->upsertPageTemplateAction->update($template, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'platform.template.update',
            $request->user(),
            null,
            $updated,
            ['key' => $updated->key, 'changes' => array_keys($request->validated())],
        );

        return ApiResponse::success(new PlatformPageTemplateResource($updated), 'Template updated');
    }

    public function enable(Request $request, PageTemplate $template): JsonResponse
    {
        return $this->setActive($request, $template, true, 'platform.template.publish');
    }

    public function disable(Request $request, PageTemplate $template): JsonResponse
    {
        return $this->setActive($request, $template, false, 'platform.template.unpublish');
    }

    private function setActive(Request $request, PageTemplate $template, bool $isActive, string $action): JsonResponse
    {
        $this->authorize('update', $template);

        $updated = $this->upsertPageTemplateAction->setActive($template, $isActive);

        $this->activityLogWriter->write(
            $request,
            $action,
            $request->user(),
            null,
            $updated,
            ['key' => $updated->key, 'is_active' => $isActive],
        );

        return ApiResponse::success(new PlatformPageTemplateResource($updated), 'Template updated');
    }
}
