<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsArticleRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdatePaymentStatusRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\ConferenceRegistrationResource;
use App\Http\Resources\NewsArticleResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SubmissionResource;
use App\Http\Resources\SubscriptionResource;
use App\Http\Resources\UserResource;
use App\Models\ConferenceRegistration;
use App\Models\NewsArticle;
use App\Models\Payment;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\Subscription;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function overview(): JsonResponse
    {
        $totalSubmissions = Submission::count();
        $pendingReview = Submission::whereIn('status', [
            SubmissionStatus::Submitted,
            SubmissionStatus::Screening,
            SubmissionStatus::UnderReview,
        ])->count();
        $publishedPapers = Publication::count();
        $activeSubscriptions = Subscription::active()->count();
        $totalRevenueUsd = (float) Payment::where('status', PaymentStatus::Paid)->sum('amount');
        $conferenceRegistrations = ConferenceRegistration::count();
        $totalUsers = User::count();

        $statusBreakdown = collect(SubmissionStatus::cases())->map(fn (SubmissionStatus $status) => [
            'status' => $status->value,
            'count' => Submission::where('status', $status)->count(),
        ])->filter(fn (array $item) => $item['count'] > 0)->values();

        // Monthly submissions for last 6 months (compatible with SQLite & MySQL/Postgres)
        $recentMonths = collect(range(5, 0))->map(function (int $monthsAgo) {
            $start = now()->subMonths($monthsAgo)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'month' => $start->format('M Y'),
                'submissions' => Submission::whereBetween('created_at', [$start, $end])->count(),
                'revenue_usd' => (float) Payment::where('status', PaymentStatus::Paid)
                    ->whereBetween('paid_at', [$start, $end])
                    ->sum('amount'),
            ];
        });

        $recentSubmissions = Submission::with(['journal', 'discipline', 'authors'])
            ->latest()
            ->limit(6)
            ->get();

        return ApiResponse::success([
            'kpis' => [
                'total_submissions' => $totalSubmissions,
                'pending_review' => $pendingReview,
                'published_papers' => $publishedPapers,
                'active_subscriptions' => $activeSubscriptions,
                'total_revenue_usd' => $totalRevenueUsd,
                'conference_registrations' => $conferenceRegistrations,
                'total_users' => $totalUsers,
            ],
            'monthly_series' => $recentMonths,
            'status_breakdown' => $statusBreakdown,
            'recent_submissions' => SubmissionResource::collection($recentSubmissions),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $query = User::query()->with('institution');

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate($request->integer('per_page', 15));

        return ApiResponse::success([
            'items' => UserResource::collection($users),
            'kpis' => [
                'total_users' => User::count(),
                'active_subscriptions' => Subscription::active()->count(),
            ],
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function storeUser(StoreUserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return ApiResponse::success(new UserResource($user->load('institution')), 'User created.', 201);
    }

    public function updateUser(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user->update($request->validated());

        return ApiResponse::success(new UserResource($user->fresh('institution')), 'User updated.');
    }

    public function deleteUser(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return ApiResponse::error('You cannot delete your own account.', 422);
        }

        $user->delete();

        return ApiResponse::success(null, 'User deleted.');
    }

    public function payments(Request $request): JsonResponse
    {
        $query = Payment::query()->with('payable');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('bill_number', 'like', "%{$search}%");
            });
        }

        $payments = $query->latest()->paginate($request->integer('per_page', 15));

        return ApiResponse::success([
            'items' => $payments->getCollection()->map(fn (Payment $payment) => [
                ...(new PaymentResource($payment))->resolve(),
                'payable_type' => class_basename($payment->payable_type),
                'payable_id' => $payment->payable_id,
            ]),
            'kpis' => [
                'total_paid_usd' => (float) Payment::where('status', PaymentStatus::Paid)->sum('amount'),
                'paid_count' => Payment::where('status', PaymentStatus::Paid)->count(),
                'pending_count' => Payment::where('status', PaymentStatus::Pending)->count(),
            ],
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }

    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Payment $payment): JsonResponse
    {
        $newStatus = PaymentStatus::from($request->string('status')->toString());

        DB::transaction(function () use ($payment, $newStatus): void {
            $payment->loadMissing('payable');

            if ($newStatus === PaymentStatus::Paid) {
                $payment->markAsPaid();
                return;
            }

            $payment->update([
                'status' => $newStatus,
                'paid_at' => null,
            ]);

            if ($newStatus === PaymentStatus::Cancelled) {
                if ($payment->payable instanceof Subscription) {
                    $payment->payable->update(['status' => SubscriptionStatus::Cancelled]);
                } elseif ($payment->payable instanceof ConferenceRegistration) {
                    $payment->payable->update(['payment_status' => PaymentStatus::Cancelled]);
                }
            }
        });

        return ApiResponse::success(
            new PaymentResource($payment->fresh()),
            'Payment status updated.'
        );
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $query = Subscription::query()->with(['user', 'institution', 'payments' => fn ($q) => $q->latest()]);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($plan = $request->query('plan')) {
            $query->where('plan', $plan);
        }

        $subscriptions = $query->latest()->paginate($request->integer('per_page', 15));

        return ApiResponse::success([
            'items' => SubscriptionResource::collection($subscriptions),
            'meta' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page' => $subscriptions->lastPage(),
                'total' => $subscriptions->total(),
            ],
        ]);
    }

    public function registrations(Request $request): JsonResponse
    {
        $query = ConferenceRegistration::query()->with(['conference', 'submission', 'payments' => fn ($q) => $q->latest()]);

        if ($category = $request->query('category')) {
            $query->where('participant_category', $category);
        }

        if ($mode = $request->query('mode')) {
            $query->where('attendance_mode', $mode);
        }

        if ($paymentStatus = $request->query('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%");
            });
        }

        $registrations = $query->latest()->paginate($request->integer('per_page', 15));

        return ApiResponse::success([
            'items' => ConferenceRegistrationResource::collection($registrations),
            'kpis' => [
                'total_registrations' => ConferenceRegistration::count(),
                'paid_registrations' => ConferenceRegistration::where('payment_status', PaymentStatus::Paid)->count(),
                'pending_registrations' => ConferenceRegistration::where('payment_status', PaymentStatus::Pending)->count(),
            ],
            'meta' => [
                'current_page' => $registrations->currentPage(),
                'last_page' => $registrations->lastPage(),
                'total' => $registrations->total(),
            ],
        ]);
    }

    public function storeNews(StoreNewsArticleRequest $request): JsonResponse
    {
        $data = $request->validated();

        $article = NewsArticle::create([
            'conference_id' => $data['conference_id'] ?? null,
            'slug' => Str::slug($data['title']) . '-' . strtolower(Str::random(4)),
            'title' => $data['title'],
            'category' => $data['category'],
            'summary' => $data['summary'],
            'body' => $data['body'],
            'published_on' => now(),
        ]);

        return ApiResponse::success(new NewsArticleResource($article), 'News article created.', 201);
    }

    public function updateNews(StoreNewsArticleRequest $request, NewsArticle $newsArticle): JsonResponse
    {
        $newsArticle->update($request->validated());

        return ApiResponse::success(new NewsArticleResource($newsArticle->fresh()), 'News article updated.');
    }

    public function deleteNews(NewsArticle $newsArticle): JsonResponse
    {
        $newsArticle->delete();

        return ApiResponse::success(null, 'News article deleted.');
    }
}
