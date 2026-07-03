<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Domain\Payment\Actions\ProcessSslcommerzIpnAction;
use App\Domain\Payment\Gateways\SslcommerzGateway;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Support\WebhookResult;
use App\Http\Controllers\Controller;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly ProcessSslcommerzIpnAction $processSslcommerzIpnAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function handle(Request $request, string $provider): JsonResponse
    {
        if ($provider !== SslcommerzGateway::PROVIDER) {
            return ApiResponse::error('Unsupported payment provider', 404);
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->post();

        $result = $this->processSslcommerzIpnAction->execute($payload);

        return $this->respond($request, $provider, $result);
    }

    private function respond(Request $request, string $provider, WebhookResult $result): JsonResponse
    {
        /** @var Payment|null $payment */
        $payment = $result->subject;

        $metadata = array_merge($result->context, ['provider' => $provider, 'outcome' => $result->outcome]);

        return match ($result->outcome) {
            WebhookResult::INVALID_SIGNATURE, WebhookResult::VALIDATION_FAILED => $this->reject($request, $payment, $metadata),
            WebhookResult::UNKNOWN_SUBJECT => ApiResponse::error('Unknown transaction', 404),
            WebhookResult::UNSUPPORTED => ApiResponse::error('Unsupported event', 422),
            WebhookResult::DUPLICATE => ApiResponse::success(null, 'Already processed'),
            default => $this->accept($request, $payment, $metadata),
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function reject(Request $request, ?Payment $payment, array $metadata): JsonResponse
    {
        $this->activityLogWriter->write(
            $request,
            'webhook.payment.rejected',
            null,
            $payment?->merchant_id,
            $payment,
            $metadata,
        );

        return ApiResponse::error('Webhook signature verification failed', 401);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function accept(Request $request, ?Payment $payment, array $metadata): JsonResponse
    {
        $this->activityLogWriter->write(
            $request,
            'webhook.payment.processed',
            null,
            $payment?->merchant_id,
            $payment,
            $metadata,
        );

        return ApiResponse::success(null, 'Webhook processed');
    }
}
