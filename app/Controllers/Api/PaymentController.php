<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Request;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;

final class PaymentController extends ApiController
{
    public function initiate(): never
    {
        $this->respond(static function (): array {
            $user = Auth::requireApi();

            return PaymentService::initiate($user, Request::body());
        }, 201, 'Payment initiated.');
    }

    public function show(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi();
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

    public function mockComplete(string $id): never
    {
        $this->respond(static function () use ($id): array {
            $user = Auth::requireApi();
            $outcome = (string) Request::input('outcome', 'success');

            return PaymentService::completeMock($user, (int) $id, $outcome);
        }, 200, 'Test payment processed.');
    }

    public function callback(string $gateway): never
    {
        \App\Core\Response::error(
            'GATEWAY_INTEGRATION_PENDING',
            ucfirst($gateway) . ' callbacks will be enabled when sandbox credentials are configured.',
            501
        );
    }
}
