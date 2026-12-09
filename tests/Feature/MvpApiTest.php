<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\SubmissionStatusUpdated;
use App\Support\BakongKhqrClient;
use Database\Seeders\MvpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MvpApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MvpSeeder::class);
    }

    public function test_public_discovery_endpoints_return_seeded_data(): void
    {
        $this->getJson('/api/v1/publications')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.items');

        $this->getJson('/api/v1/publications/explainable-ai-clinical-decision-making')
            ->assertOk()
            ->assertJsonPath('data.doi', '10.0000/camnoi.2026.0128');

        $this->getJson('/api/v1/journals')
            ->assertOk()
            ->assertJsonCount(6, 'data');

        $this->getJson('/api/v1/conference')
            ->assertOk()
            ->assertJsonPath('data.slug', 'camnoi-2026');

        $this->getJson('/api/v1/news')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_researcher_needs_active_1_year_subscription_via_bakong_before_submitting_paper(): void
    {
        Storage::fake('local');

        $this->mock(BakongKhqrClient::class, function ($mock): void {
            $mock->shouldReceive('generate')
                ->once()
                ->andReturn(['qr' => '00020101021129...', 'md5' => 'abc123md5hash']);

            // Should only be called once due to idempotency guard on second check
            $mock->shouldReceive('checkTransactionByMd5')
                ->once()
                ->with('abc123md5hash')
                ->andReturn(true);
        });

        // 1. Register researcher
        $registerRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Dr. Dara',
            'email' => 'dara@rupp.edu.kh',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'orcid' => '0000-0002-1825-0097',
        ])->assertCreated();

        $token = $registerRes->json('data.token');
        $journalId = Journal::first()->id;
        $disciplineId = Discipline::first()->id;

        // 1b. Free Basic plan ($0) does NOT unlock paper submission
        $this->withToken($token)->postJson('/api/v1/subscriptions', [
            'plan' => 'basic',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.amount', 0);

        // 2. Submission blocked without paid 1-year subscription ($1 or $5)
        $this->withToken($token)->postJson('/api/v1/submissions', [
            'journal_id' => $journalId,
            'discipline_id' => $disciplineId,
            'title' => 'A Novel Approach to Clean Energy',
            'abstract' => str_repeat('Research abstract content. ', 5),
            'keywords' => 'energy, sustainability',
            'article_type' => 'research_article',
            'author_name' => 'Dr. Dara',
            'author_email' => 'dara@rupp.edu.kh',
            'institution' => 'RUPP',
            'department' => 'Engineering',
            'manuscript' => UploadedFile::fake()->create('paper.pdf', 500, 'application/pdf'),
            'funding_declaration' => 'No external funding',
            'conflict_declaration' => 'None declared',
            'ethics_declaration' => 'Exempt',
            'originality_confirmed' => true,
            'author_approval_confirmed' => true,
            'ethics_confirmed' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['subscription_check']);

        // 3. Create 1-year Professional subscription (generates Bakong KHQR)
        $subRes = $this->withToken($token)->postJson('/api/v1/subscriptions', [
            'plan' => 'professional',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $transactionId = $subRes->json('data.latest_payment.transaction_id');
        $this->assertNotEmpty($transactionId);

        // 4. Verify Bakong payment -> activates 1-year subscription
        $this->getJson("/api/v1/payments/{$transactionId}/check")
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::Paid->value);

        // 5. Idempotency check: second call returns paid without calling Bakong API again
        $this->getJson("/api/v1/payments/{$transactionId}/check")
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::Paid->value);

        // 6. Now submission succeeds
        $submitRes = $this->withToken($token)->postJson('/api/v1/submissions', [
            'journal_id' => $journalId,
            'discipline_id' => $disciplineId,
            'title' => 'A Novel Approach to Clean Energy',
            'abstract' => str_repeat('Research abstract content. ', 5),
            'keywords' => 'energy, sustainability',
            'article_type' => 'research_article',
            'author_name' => 'Dr. Dara',
            'author_email' => 'dara@rupp.edu.kh',
            'institution' => 'RUPP',
            'department' => 'Engineering',
            'orcid' => '0000-0002-1825-0097',
            'manuscript' => UploadedFile::fake()->create('paper.pdf', 500, 'application/pdf'),
            'funding_declaration' => 'No external funding',
            'conflict_declaration' => 'None declared',
            'ethics_declaration' => 'Exempt',
            'originality_confirmed' => true,
            'author_approval_confirmed' => true,
            'ethics_confirmed' => true,
        ])->assertCreated()
            ->assertJsonPath('data.status', SubmissionStatus::Submitted->value);

        $paperCode = $submitRes->json('data.paper_code');
        $submissionId = $submitRes->json('data.id');
        $this->assertStringStartsWith('CN-', $paperCode);

        // 6b. Author can edit submission while status is submitted
        $this->withToken($token)
            ->patchJson("/api/v1/submissions/{$submissionId}", [
                'title' => 'Updated Clean Energy Manuscript Title',
                'abstract' => str_repeat('Updated research abstract content. ', 4),
                'keywords' => 'energy, clean-tech',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Clean Energy Manuscript Title');

        // 7. Editor updates submission status
        $editor = User::where('email', 'editor@camnoi.org')->first();
        $this->actingAs($editor)
            ->patchJson("/api/v1/submissions/{$submissionId}/status", ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        // 7b. Author cannot edit submission once accepted
        $this->withToken($token)
            ->patchJson("/api/v1/submissions/{$submissionId}", [
                'title' => 'Should Not Update',
                'abstract' => str_repeat('Blocked edit attempt. ', 5),
                'keywords' => 'blocked',
            ])
            ->assertForbidden();
    }

    public function test_conference_registration_with_bakong_payment(): void
    {
        $this->mock(BakongKhqrClient::class, function ($mock): void {
            $mock->shouldReceive('generate')
                ->once()
                ->andReturn(['qr' => '00020101021129...', 'md5' => 'confmd5hash']);

            $mock->shouldReceive('checkTransactionByMd5')
                ->once()
                ->with('confmd5hash')
                ->andReturn(true);
        });

        $regRes = $this->postJson('/api/v1/conference/register', [
            'full_name' => 'Sokha Meas',
            'email' => 'sokha@example.com',
            'institution' => 'ITC',
            'country' => 'Cambodia',
            'participant_category' => 'student',
            'attendance_mode' => 'onsite',
            'privacy_consent' => true,
        ])->assertCreated()
            ->assertJsonPath('data.fee_amount', 50);

        $transactionId = $regRes->json('data.latest_payment.transaction_id');

        $this->getJson("/api/v1/payments/{$transactionId}/check")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');
    }

    public function test_admin_dashboard_endpoints_and_publish_notification(): void
    {
        Notification::fake();

        $editor = User::where('email', 'editor@camnoi.org')->first();
        $researcher = User::create([
            'name' => 'Researcher Test',
            'email' => 'researcher@rupp.edu.kh',
            'password' => 'password123',
        ]);

        // Non-editorial user cannot access admin endpoints
        $this->actingAs($researcher)
            ->getJson('/api/v1/admin/overview')
            ->assertForbidden();

        // Editor can access overview, users, payments, registrations
        $this->actingAs($editor)
            ->getJson('/api/v1/admin/overview')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['kpis', 'monthly_series', 'status_breakdown', 'recent_submissions'],
            ]);

        $this->actingAs($editor)
            ->getJson('/api/v1/admin/users?search=Researcher')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $this->actingAs($editor)
            ->postJson('/api/v1/admin/users', [
                'name' => 'New Reviewer',
                'email' => 'new-reviewer@rupp.edu.kh',
                'password' => 'password123',
                'role' => 'reviewer',
            ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'reviewer');

        $this->actingAs($editor)
            ->patchJson("/api/v1/admin/users/{$researcher->id}", ['role' => 'reviewer'])
            ->assertOk()
            ->assertJsonPath('data.role', 'reviewer');

        $this->actingAs($editor)
            ->getJson('/api/v1/admin/payments')
            ->assertOk()
            ->assertJsonStructure(['data' => ['items', 'kpis', 'meta']]);

        $pendingPayment = \App\Models\Payment::create([
            'payable_type' => \App\Models\Subscription::class,
            'payable_id' => \App\Models\Subscription::create([
                'user_id' => $researcher->id,
                'plan' => \App\Enums\SubscriptionPlan::Professional,
                'amount' => 1.00,
                'status' => \App\Enums\SubscriptionStatus::Pending,
            ])->id,
            'transaction_id' => 'TXN-ADMIN-TEST',
            'bill_number' => 'SUB-ADMINTEST',
            'amount' => 1.00,
            'currency' => 'USD',
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($editor)
            ->patchJson("/api/v1/admin/payments/{$pendingPayment->id}/status", ['status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->assertTrue($researcher->fresh()->hasActiveSubscription());

        $this->actingAs($editor)
            ->getJson('/api/v1/admin/conference/registrations')
            ->assertOk()
            ->assertJsonStructure(['data' => ['items', 'kpis', 'meta']]);
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::create([
            'name' => 'Profile User',
            'email' => 'profile@rupp.edu.kh',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->patchJson('/api/v1/auth/profile', [
                'name' => 'Dr. Profile User',
                'department' => 'Environmental Science',
                'orcid' => '0000-0002-1825-0097',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Dr. Profile User')
            ->assertJsonPath('data.department', 'Environmental Science');

        $this->actingAs($user)
            ->patchJson('/api/v1/auth/password', [
                'current_password' => 'password123',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertOk();
    }
}
