<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Exceptions\ResourceNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\ConferenceRegistration;
use App\Models\Payment;
use App\Models\Subscription;
use App\Support\ApiResponse;
use App\Support\BakongKhqrClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function check(string $transactionId, BakongKhqrClient $bakong): JsonResponse
    {
        $payment = Payment::query()
            ->with('payable')
            ->where('transaction_id', $transactionId)
            ->first();

        if (! $payment) {
            throw new ResourceNotFoundException('Payment transaction not found.');
        }

        $payable = $payment->payable;
        $isCancelled = ($payable instanceof Subscription && $payable->isCancelled())
            || ($payable instanceof ConferenceRegistration && $payable->payment_status === PaymentStatus::Cancelled);

        if ($isCancelled) {
            throw new PaymentException('Order cancelled, cannot complete payment.');
        }

        // Idempotency guard: skip external API call if already confirmed
        if ($payment->isPaid()) {
            return ApiResponse::success(new PaymentResource($payment));
        }

        if ($payment->md5 && $bakong->checkTransactionByMd5($payment->md5)) {
            DB::transaction(fn () => $payment->markAsPaid());
        }

        return ApiResponse::success(new PaymentResource($payment->fresh()));
    }
}
