<?php

namespace Tests\Feature;

use App\Enums\ArticleType;
use App\Enums\AttendanceMode;
use App\Enums\ParticipantCategory;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\User;
use App\Support\BakongKhqrClient;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JournalMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_discovery_endpoints_return_seeded_data(): void
    {
        $this->getJson('/api/v1/publications')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.items');

        $this->getJson('/api/v1/journals')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/conference')
            ->assertOk()
            ->assertJsonPath('data.slug', 'camnoi-2026');
    }

    public function test_user_can_subscribe_for_one_year_via_bakong_khqr_and_submit_paper(): void
    {
        Storage::fake('local');

        $this->mock(BakongKhqrClient::class, function ($mock): void {
            $mock->shouldReceive('generate')
                ->once()
                ->andReturn(['qr' => '000201010212...', 'md5' => 'mock-md5-hash-123']);

            $mock->shouldReceive('checkTransactionByMd5')
                ->once()
                ->with('mock-md5-hash-123')
                ->andReturn(true);
        });

        $user = User::factory()->create();
        $journal = Journal::firstOrFail();
        $discipline = Discipline::firstOrFail();

        $payload = [
            'journal_id' => $journal->id,
            'discipline_id' => $discipline->id,
            'title' => 'AI-assisted diagnosis in rural clinics',
            'abstract' => str_repeat('Clinical AI evaluation across rural health centers. ', 3),
            'keywords' => 'AI, healthcare',
            'article_type' => ArticleType::ResearchArticle->value,
            'author_name' => $user->name,
            'author_email' => $user->email,
            'institution' => 'Royal University of Phnom Penh',
            'department' => 'Computer Science',
            'orcid' => '0000-0002-1825-0097',
            'manuscript' => UploadedFile::fake()->create('paper.pdf', 512, 'application/pdf'),
            'funding_declaration' => 'No external funding',
            'conflict_declaration' => 'None declared',
            'ethics_declaration' => 'Exempt',
            'originality_confirmed' => true,
            'author_approval_confirmed' => true,
            'ethics_confirmed' => true,
        ];

        // 1. Blocked before active 1-year subscription
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/submissions', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subscription_check']);

        // 2. Create 1-year Professional subscription (generates Bakong KHQR)
        $subResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/subscriptions', ['plan' => SubscriptionPlan::Professional->value])
            ->assertCreated()
            ->assertJsonPath('data.status', SubscriptionStatus::Pending->value);

        $transactionId = $subResponse->json('data.latest_payment.transaction_id');

        // 3. Check Bakong payment -> marks paid & activates 1-year subscription
        $this->getJson("/api/v1/payments/{$transactionId}/check")
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::Paid->value);

        // Idempotent second check does not call Bakong again
        $this->getJson("/api/v1/payments/{$transactionId}/check")
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::Paid->value);

        $this->assertTrue($user->fresh()->hasActiveSubscription());

        // 4. Now paper submission succeeds
        $submissionResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/submissions', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');

        $paperCode = $submissionResponse->json('data.paper_code');
        $this->assertNotEmpty($paperCode);
    }

    public function test_conference_registration_generates_bakong_khqr(): void
    {
        $this->mock(BakongKhqrClient::class, function ($mock): void {
            $mock->shouldReceive('generate')
                ->once()
                ->andReturn(['qr' => '000201010212-conf', 'md5' => 'conf-md5-456']);
        });

        $this->postJson('/api/v1/conference/register', [
            'full_name' => 'Dr. Sokha Chan',
            'email' => 'sokha@rupp.edu.kh',
            'institution' => 'Royal University of Phnom Penh',
            'country' => 'Cambodia',
            'participant_category' => ParticipantCategory::Academic->value,
            'attendance_mode' => AttendanceMode::Onsite->value,
            'privacy_consent' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.fee_amount', 100)
            ->assertJsonPath('data.latest_payment.md5', 'conf-md5-456');
    }
}
