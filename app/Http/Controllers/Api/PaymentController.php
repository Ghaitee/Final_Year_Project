<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;
use App\Support\ApiAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentController extends ApiController
{
    public function initiate(Request $request): JsonResponse
    {
        return $this->respond(static function () use ($request): array {
            $user = ApiAuth::require($request);

            return PaymentService::initiate($user, $request->all());
        }, 201, 'Payment initiated.');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request);
            $payment = PaymentRepository::find((int) $id);

            if ($payment === null) {
                throw new ApiException('PAYMENT_NOT_FOUND', 'Payment not found.', 404);
            }

            if ((int) $payment['customer_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
                throw new ApiException('FORBIDDEN', 'You cannot view this payment.', 403);
            }

            return ['payment' => $payment];
        });
    }

    public function mockComplete(Request $request, string $id): JsonResponse
    {
        return $this->respond(static function () use ($request, $id): array {
            $user = ApiAuth::require($request);
            $outcome = (string) $request->input('outcome', 'success');

            return PaymentService::completeMock($user, (int) $id, $outcome);
        }, 200, 'Test payment processed.');
    }

    public function callback(string $gateway): JsonResponse
    {
        throw new ApiException(
            'GATEWAY_INTEGRATION_PENDING',
            ucfirst($gateway).' callbacks will be enabled when sandbox credentials are configured.',
            501
        );
    }
}
