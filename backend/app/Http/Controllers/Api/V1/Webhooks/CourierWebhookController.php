<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Domain\Payment\Support\WebhookResult;
use App\Domain\Shipping\Actions\ProcessCourierWebhookAction;
use App\Domain\Shipping\Models\Shipment;
use App\Http\Controllers\Controller;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourierWebhookController extends Controller
{
    public function __construct(
        private readonly ProcessCourierWebhookAction $processCourierWebhookAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function handle(Request $request, string $provider): JsonResponse
    {
        if (! is_array(config("services.couriers.{$provider}"))) {
            return ApiResponse::error('Unsupported courier provider', 404);
        }

        $result = $this->processCourierWebhookAction->execute(
            $provider,
            $request->getContent(),
            $request->header('X-Webhook-Signature'),
        );

        /** @var Shipment|null $shipment */
        $shipment = $result->subject;

        $metadata = array_merge($result->context, ['provider' => $provider, 'outcome' => $result->outcome]);

        return match ($result->outcome) {
            WebhookResult::INVALID_SIGNATURE => $this->reject($request, $metadata),
            WebhookResult::UNKNOWN_SUBJECT => ApiResponse::error('Unknown shipment', 404),
            WebhookResult::UNSUPPORTED => ApiResponse::error('Unsupported event', 422),
            WebhookResult::DUPLICATE => ApiResponse::success(null, 'Already processed'),
            default => $this->accept($request, $shipment, $metadata),
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function reject(Request $request, array $metadata): JsonResponse
    {
        $this->activityLogWriter->write(
            $request,
            'webhook.courier.rejected',
            null,
            null,
            null,
            $metadata,
        );

        return ApiResponse::error('Webhook signature verification failed', 401);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function accept(Request $request, ?Shipment $shipment, array $metadata): JsonResponse
    {
        $this->activityLogWriter->write(
            $request,
            'webhook.courier.processed',
            null,
            $shipment?->merchant_id,
            $shipment,
            $metadata,
        );

        return ApiResponse::success(null, 'Webhook processed');
    }
}
