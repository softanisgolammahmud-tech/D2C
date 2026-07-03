<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Order\Models\Customer;
use App\Domain\Order\Repositories\CustomerRepository;
use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerRepository $customerRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Customer::class);

        $customers = $this->customerRepository->paginateForMerchant(
            MerchantContext::id($request),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'customers' => CustomerResource::collection($customers),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $this->authorize('view', $customer);

        $customer = $this->customerRepository->findForMerchant(
            MerchantContext::id($request),
            $customer->id,
        );

        return ApiResponse::success(new CustomerResource($customer));
    }
}
