<?php

namespace App\Http\Controllers\Api;

use App\Enums\ParticipantCategory;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Conference\StoreRegistrationRequest;
use App\Http\Resources\ConferenceRegistrationResource;
use App\Http\Resources\ConferenceResource;
use App\Http\Resources\NewsArticleResource;
use App\Models\Conference;
use App\Models\ConferenceRegistration;
use App\Models\NewsArticle;
use App\Models\Submission;
use App\Support\ApiResponse;
use App\Support\BakongKhqrClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConferenceController extends Controller
{
    public function show(?string $slug = null): JsonResponse
    {
        $query = Conference::query()->with(['importantDates', 'programSessions', 'committeeMembers']);

        $conference = $slug
            ? $query->where('slug', $slug)->firstOrFail()
            : $query->where('is_active', true)->latest('start_date')->firstOrFail();

        return ApiResponse::success(new ConferenceResource($conference));
    }

    public function news(): JsonResponse
    {
        $articles = NewsArticle::query()->orderByDesc('published_on')->paginate(12);

        return ApiResponse::success(NewsArticleResource::collection($articles));
    }

    public function newsShow(string $slug): JsonResponse
    {
        $article = NewsArticle::query()->where('slug', $slug)->firstOrFail();

        return ApiResponse::success(new NewsArticleResource($article));
    }

    public function register(StoreRegistrationRequest $request, BakongKhqrClient $bakong, ?string $slug = null): JsonResponse
    {
        $conference = $slug
            ? Conference::where('slug', $slug)->firstOrFail()
            : Conference::where('is_active', true)->latest('start_date')->firstOrFail();

        $category = ParticipantCategory::from($request->string('participant_category')->toString());
        $feeAmount = $category->feeUsd();
        $submissionId = $request->filled('paper_code')
            ? Submission::where('paper_code', $request->string('paper_code')->toString())->value('id')
            : null;

        $registration = DB::transaction(function () use ($conference, $request, $category, $feeAmount, $submissionId, $bakong): ConferenceRegistration {
            $registration = ConferenceRegistration::create([
                'conference_id' => $conference->id,
                'user_id' => $request->user()?->id,
                'submission_id' => $submissionId,
                'full_name' => $request->string('full_name')->toString(),
                'email' => $request->string('email')->toString(),
                'institution' => $request->string('institution')->toString(),
                'country' => $request->string('country')->toString(),
                'participant_category' => $category,
                'attendance_mode' => $request->string('attendance_mode')->toString(),
                'fee_amount' => $feeAmount,
                'payment_status' => PaymentStatus::Pending,
                'privacy_consent' => $request->boolean('privacy_consent'),
            ]);

            $billNumber = 'CONF-' . strtoupper(Str::random(8));
            $khqr = $bakong->generate(
                amount: $feeAmount,
                billNumber: $billNumber,
                purpose: "{$conference->name} registration ({$category->label()})",
            );

            $registration->payments()->create([
                'transaction_id' => (string) Str::uuid(),
                'bill_number' => $billNumber,
                'md5' => $khqr['md5'],
                'qr_string' => $khqr['qr'],
                'amount' => $feeAmount,
                'currency' => 'USD',
                'status' => PaymentStatus::Pending,
                'expires_at' => now()->addMinutes(5),
            ]);

            return $registration;
        });

        return ApiResponse::success(
            new ConferenceRegistrationResource($registration->load(['payments' => fn ($q) => $q->latest()])),
            'Registration created. Complete payment via Bakong KHQR.',
            201,
        );
    }
}
