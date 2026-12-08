<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\StoreSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use App\Support\ApiResponse;
use App\Support\BakongKhqrClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = collect(SubscriptionPlan::cases())->map(fn(SubscriptionPlan $plan) => [
            'id' => $plan->value,
            'label' => $plan->label(),
            'price_usd' => $plan->priceUsd(),
            'duration_years' => $plan->durationYears(),
            'can_submit_papers' => $plan->canSubmitPapers(),
        ]);

        return ApiResponse::success($plans);
    }

    public function index(Request $request): JsonResponse
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->with(['payments' => fn($q) => $q->latest()])
            ->latest()
            ->get();

        return ApiResponse::success(SubscriptionResource::collection($subscriptions));
    }

    public function store(StoreSubscriptionRequest $request, BakongKhqrClient $bakong): JsonResponse
    {
        $plan = SubscriptionPlan::from($request->string('plan')->toString());
        $user = $request->user();

        $subscription = DB::transaction(function () use ($plan, $user, $request, $bakong): Subscription {
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'institution_id' => $request->integer('institution_id') ?: $user->institution_id,
                'plan' => $plan,
                'amount' => $plan->priceUsd(),
                'status' => SubscriptionStatus::Pending,
            ]);

            if (! $plan->requiresPayment()) {
                $subscription->activateForOneYear();

                return $subscription;
            }

            $billNumber = 'SUB-' . strtoupper(Str::random(8));
            $khqr = $bakong->generate(
                amount: $plan->priceUsd(),
                billNumber: $billNumber,
                purpose: "Journal Subscription",
            );

            $subscription->payments()->create([
                'transaction_id' => (string) Str::uuid(),
                'bill_number' => $billNumber,
                'md5' => $khqr['md5'],
                'qr_string' => $khqr['qr'],
                'amount' => $plan->priceUsd(),
                'currency' => 'USD',
                'status' => PaymentStatus::Pending,
                'expires_at' => now()->addMinutes(5),
            ]);

            return $subscription;
        });

        return ApiResponse::success(
            new SubscriptionResource($subscription->load(['payments' => fn($q) => $q->latest()])),
            $plan->requiresPayment() ? 'Subscription created. Complete payment via Bakong KHQR.' : '1-year subscription activated.',
            201,
        );
    }
}
