<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Payment\Actions\VerifyManualPaymentAction;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Repositories\PaymentRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Payments\VerifyPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly VerifyManualPaymentAction $verifyManualPaymentAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Payment::class);

        $payments = $this->paymentRepository->paginateForMerchant(
            MerchantContext::id($request),
            $request->query('status'),
            $request->query('method'),
            (int) $request->query('per_page', '15'),
        );

        return ApiResponse::success([
            'payments' => PaymentResource::collection($payments),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function verify(VerifyPaymentRequest $request, Payment $payment): JsonResponse
    {
        return $this->decide($request, $payment, true);
    }

    public function reject(VerifyPaymentRequest $request, Payment $payment): JsonResponse
    {
        return $this->decide($request, $payment, false);
    }

    private function decide(VerifyPaymentRequest $request, Payment $payment, bool $approve): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $payment = $this->paymentRepository->findForMerchant($merchantId, $payment->id);

        $updated = $this->verifyManualPaymentAction->execute(
            $payment,
            (int) $request->user()?->id,
            $approve,
        );

        $this->activityLogWriter->write(
            $request,
            $approve ? 'merchant.payment.verify' : 'merchant.payment.reject',
            $request->user(),
            $merchantId,
            $updated,
            [
                'status' => $updated->status->value,
                'transaction_id' => $updated->transaction_id,
                'note' => $request->validated('note'),
            ],
        );

        return ApiResponse::success(
            new PaymentResource($updated->load('order.customer')),
            $approve ? 'Payment verified' : 'Payment rejected',
        );
    }
}
