<?php

namespace Database\Seeders;

use App\Enums\ArticleEventType;
use App\Enums\ManuscriptFileType;
use App\Enums\ManuscriptStatus;
use App\Enums\ReviewRecommendation;
use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleEvent;
use App\Models\ArticleReference;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Keyword;
use App\Models\Manuscript;
use App\Models\ManuscriptAuthor;
use App\Models\ManuscriptFile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class JournalSeeder extends Seeder
{
    /**
     * Seed sample IEEE-style journal publishing data.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $users = $this->seedUsers($password);
        $journals = $this->seedJournals();
        $issues = $this->seedIssues($journals);
        $keywords = $this->seedKeywords();

        $this->seedPublishedPaperOne($journals['intelligent'], $issues['is_v1_n1'], $users, $keywords);
        $this->seedPublishedPaperTwo($journals['intelligent'], $issues['is_v1_n2'], $users, $keywords);
        $this->seedPublishedSevenAuthorPaper($journals['communications'], $issues['cn_v2_n1'], $users, $keywords);
        $this->seedInFlightManuscripts($journals, $users, $keywords);
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(string $password): array
    {
        $definitions = [
            'admin' => [
                'email' => 'admin@camnoi.org',
                'given_name' => 'Sovann',
                'family_name' => 'Keo',
                'orcid' => '0000-0001-1000-0001',
                'roles' => [UserRole::Admin, UserRole::Editor],
            ],
            'editor' => [
                'email' => 'editor@camnoi.org',
                'given_name' => 'Dara',
                'family_name' => 'Meas',
                'orcid' => '0000-0001-1000-0002',
                'roles' => [UserRole::Editor, UserRole::Reviewer],
            ],
            'reviewer1' => [
                'email' => 'reviewer1@camnoi.org',
                'given_name' => 'Hiroshi',
                'family_name' => 'Tanaka',
                'orcid' => '0000-0002-2000-0001',
                'roles' => [UserRole::Reviewer, UserRole::Author],
            ],
            'reviewer2' => [
                'email' => 'reviewer2@camnoi.org',
                'given_name' => 'Priya',
                'family_name' => 'Nair',
                'orcid' => '0000-0002-2000-0002',
                'roles' => [UserRole::Reviewer, UserRole::Author],
            ],
            'reviewer3' => [
                'email' => 'reviewer3@camnoi.org',
                'given_name' => 'Lukas',
                'family_name' => 'Weber',
                'orcid' => '0000-0002-2000-0003',
                'roles' => [UserRole::Reviewer],
            ],
            'author1' => [
                'email' => 'channarong.sok@camnoi.org',
                'given_name' => 'Channarong',
                'family_name' => 'Sok',
                'orcid' => '0000-0003-3000-0001',
                'roles' => [UserRole::Author],
            ],
            'author2' => [
                'email' => 'wei.lin@camnoi.org',
                'given_name' => 'Wei Ming',
                'family_name' => 'Lin',
                'orcid' => '0000-0003-3000-0002',
                'roles' => [UserRole::Author],
            ],
            'author3' => [
                'email' => 'elena.rostova@camnoi.org',
                'given_name' => 'Elena',
                'family_name' => 'Rostova',
                'orcid' => '0000-0003-3000-0003',
                'roles' => [UserRole::Author, UserRole::Reviewer],
            ],
            'author4' => [
                'email' => 'marcus.chen@camnoi.org',
                'given_name' => 'Marcus',
                'family_name' => 'Chen',
                'orcid' => '0000-0003-3000-000X',
                'roles' => [UserRole::Author],
            ],
        ];

        $users = [];
        foreach ($definitions as $key => $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'given_name' => $data['given_name'],
                    'family_name' => $data['family_name'],
                    'orcid' => $data['orcid'],
                    'email_verified_at' => now(),
                    'password' => $password,
                ],
            );

            foreach ($data['roles'] as $role) {
                $user->assignRole($role);
            }

            $users[$key] = $user;
        }

        return $users;
    }

    /**
     * @return array<string, Journal>
     */
    private function seedJournals(): array
    {
        $intelligent = Journal::query()->firstOrCreate(
            ['abbrev_title' => 'Camnoi Trans. Intell. Syst.'],
            [
                'title' => 'Camnoi Transactions on Intelligent Systems',
                'issn_print' => '2790-101X',
                'issn_online' => '2790-1028',
            ],
        );

        $communications = Journal::query()->firstOrCreate(
            ['abbrev_title' => 'Camnoi J. Commun. Netw.'],
            [
                'title' => 'Camnoi Journal of Communications and Networks',
                'issn_print' => '2790-2040',
                'issn_online' => '2790-2059',
            ],
        );

        return [
            'intelligent' => $intelligent,
            'communications' => $communications,
        ];
    }

    /**
     * @param  array<string, Journal>  $journals
     * @return array<string, Issue>
     */
    private function seedIssues(array $journals): array
    {
        return [
            'is_v1_n1' => Issue::query()->firstOrCreate(
                ['journal_id' => $journals['intelligent']->id, 'volume' => 1, 'number' => 1],
                ['pub_date' => '2026-03-15'],
            ),
            'is_v1_n2' => Issue::query()->firstOrCreate(
                ['journal_id' => $journals['intelligent']->id, 'volume' => 1, 'number' => 2],
                ['pub_date' => '2026-06-15'],
            ),
            'cn_v2_n1' => Issue::query()->firstOrCreate(
                ['journal_id' => $journals['communications']->id, 'volume' => 2, 'number' => 1],
                ['pub_date' => '2026-05-20'],
            ),
        ];
    }

    /**
     * @return array<string, Keyword>
     */
    private function seedKeywords(): array
    {
        $terms = [
            'Distributed Systems',
            'Federated Learning',
            'Edge Computing',
            'Consensus Protocols',
            'Zero-Knowledge Proofs',
            '6G Networks',
            'Transformer Architectures',
            'Energy Efficiency',
            'Fault Tolerance',
            'Network Slicing',
        ];

        $keywords = [];
        foreach ($terms as $term) {
            $keywords[$term] = Keyword::query()->firstOrCreate(['term' => $term]);
        }

        return $keywords;
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Keyword>  $keywords
     */
    private function seedPublishedPaperOne(Journal $journal, Issue $issue, array $users, array $keywords): void
    {
        $title = 'Adaptive Byzantine Fault-Tolerant Consensus for Heterogeneous Edge Clusters';

        $manuscript = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journal->id, 'title' => $title],
            [
                'submitter_id' => $users['author1']->id,
                'abstract' => 'Edge computing deployments operate over unreliable wireless links with asymmetric compute capacity. This paper presents an adaptive Byzantine fault-tolerant consensus protocol that dynamically weights validator committees and reduces commit latency by 34% across geo-distributed testbeds.',
                'status' => ManuscriptStatus::Published,
                'submitted_at' => '2026-01-08 09:30:00',
                'decided_at' => '2026-02-19 14:15:00',
            ],
        );

        $this->attachAuthors($manuscript, [
            [
                'author_order' => 1,
                'user_id' => $users['author1']->id,
                'given_name' => 'Channarong',
                'family_name' => 'Sok',
                'affiliation' => 'Institute of Technology of Cambodia, Phnom Penh, Cambodia',
                'is_corresponding' => true,
            ],
            [
                'author_order' => 2,
                'user_id' => $users['author2']->id,
                'given_name' => 'Wei Ming',
                'family_name' => 'Lin',
                'affiliation' => 'National University of Singapore, Singapore',
                'is_corresponding' => false,
            ],
        ]);

        $manuscript->keywords()->syncWithoutDetaching([
            $keywords['Distributed Systems']->id,
            $keywords['Edge Computing']->id,
            $keywords['Consensus Protocols']->id,
            $keywords['Fault Tolerance']->id,
        ]);

        $this->seedFiles($manuscript, [
            ['version' => 1, 'file_type' => ManuscriptFileType::Manuscript, 'storage_path' => 'manuscripts/bft-edge/v1/paper.pdf', 'uploaded_at' => '2026-01-08 09:30:00'],
            ['version' => 1, 'file_type' => ManuscriptFileType::Figure, 'storage_path' => 'manuscripts/bft-edge/v1/latency-cdf.svg', 'uploaded_at' => '2026-01-08 09:30:00'],
            ['version' => 2, 'file_type' => ManuscriptFileType::CameraReady, 'storage_path' => 'manuscripts/bft-edge/v2/camera-ready.pdf', 'uploaded_at' => '2026-02-25 11:00:00'],
        ]);

        $this->seedReviews($manuscript, [
            [
                'reviewer_id' => $users['reviewer1']->id,
                'round' => 1,
                'invited_at' => '2026-01-10 10:00:00',
                'due_date' => '2026-01-31',
                'completed_at' => '2026-01-28 16:40:00',
                'recommendation' => ReviewRecommendation::MinorRevision,
                'comments_author' => 'Strong experimental methodology. Please clarify view-change timeout tuning under packet loss above 15%.',
                'comments_editor' => 'Solid contribution suitable after minor clarifications.',
            ],
            [
                'reviewer_id' => $users['reviewer2']->id,
                'round' => 1,
                'invited_at' => '2026-01-10 10:00:00',
                'due_date' => '2026-01-31',
                'completed_at' => '2026-02-02 08:20:00',
                'recommendation' => ReviewRecommendation::Accept,
                'comments_author' => 'Clear proofs and reproducible benchmarks. Well written.',
                'comments_editor' => 'Recommended for acceptance.',
            ],
        ]);

        $article = Article::query()->firstOrCreate(
            ['manuscript_id' => $manuscript->id],
            [
                'issue_id' => $issue->id,
                'doi' => '10.1109/CTIS.2026.100101',
                'first_page' => 1,
                'last_page' => 14,
                'published_at' => '2026-03-15',
            ],
        );

        $this->seedArticleReferences($article, [
            ['position' => 1, 'raw_text' => 'M. Castro and B. Liskov, "Practical Byzantine fault tolerance," in Proc. 3rd Symp. Operating Syst. Des. Implement. (OSDI), New Orleans, LA, USA, Feb. 1999, pp. 173–186.', 'doi' => '10.5555/296806.296824'],
            ['position' => 2, 'raw_text' => 'M. Yin, D. Malkhi, M. K. Reiter, G. G. Gueta, and I. Abraham, "HotStuff: BFT consensus with linearity and responsiveness," in Proc. ACM Symp. Princ. Distrib. Comput. (PODC), Toronto, ON, Canada, Jul. 2019, pp. 347–356.', 'doi' => '10.1145/3293611.3331591'],
        ]);

        $this->seedArticleEvents($article, views: 18, downloads: 11);
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Keyword>  $keywords
     */
    private function seedPublishedPaperTwo(Journal $journal, Issue $issue, array $users, array $keywords): void
    {
        $title = 'Communication-Efficient Federated Learning with Quantized Sparse Gradients';

        $manuscript = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journal->id, 'title' => $title],
            [
                'submitter_id' => $users['author3']->id,
                'abstract' => 'Federated training of foundation models on resource-constrained clients is bottlenecked by uplink bandwidth. We combine error-feedback top-k sparsification with adaptive 4-bit quantization to reduce uplink traffic by 18x while preserving convergence guarantees.',
                'status' => ManuscriptStatus::Published,
                'submitted_at' => '2026-02-12 11:00:00',
                'decided_at' => '2026-04-20 17:30:00',
            ],
        );

        $this->attachAuthors($manuscript, [
            [
                'author_order' => 1,
                'user_id' => $users['author3']->id,
                'given_name' => 'Elena',
                'family_name' => 'Rostova',
                'affiliation' => 'ETH Zurich, Zurich, Switzerland',
                'is_corresponding' => true,
            ],
            [
                'author_order' => 2,
                'user_id' => $users['author4']->id,
                'given_name' => 'Marcus',
                'family_name' => 'Chen',
                'affiliation' => 'University of Melbourne, Melbourne, Australia',
                'is_corresponding' => false,
            ],
            [
                'author_order' => 3,
                'user_id' => $users['reviewer1']->id,
                'given_name' => 'Hiroshi',
                'family_name' => 'Tanaka',
                'affiliation' => 'University of Tokyo, Tokyo, Japan',
                'is_corresponding' => false,
            ],
        ]);

        $manuscript->keywords()->syncWithoutDetaching([
            $keywords['Federated Learning']->id,
            $keywords['Transformer Architectures']->id,
            $keywords['Energy Efficiency']->id,
        ]);

        $this->seedFiles($manuscript, [
            ['version' => 1, 'file_type' => ManuscriptFileType::Manuscript, 'storage_path' => 'manuscripts/fed-quant/v1/draft.pdf', 'uploaded_at' => '2026-02-12 11:00:00'],
            ['version' => 2, 'file_type' => ManuscriptFileType::CameraReady, 'storage_path' => 'manuscripts/fed-quant/v2/final.pdf', 'uploaded_at' => '2026-05-01 09:15:00'],
        ]);

        $this->seedReviews($manuscript, [
            [
                'reviewer_id' => $users['reviewer2']->id,
                'round' => 1,
                'invited_at' => '2026-02-15 09:00:00',
                'due_date' => '2026-03-10',
                'completed_at' => '2026-03-08 12:10:00',
                'recommendation' => ReviewRecommendation::MajorRevision,
                'comments_author' => 'Include non-IID Dirichlet alpha=0.1 ablation and wall-clock energy breakdown.',
                'comments_editor' => 'Needs stronger non-IID evaluation before acceptance.',
            ],
            [
                'reviewer_id' => $users['reviewer2']->id,
                'round' => 2,
                'invited_at' => '2026-04-02 10:00:00',
                'due_date' => '2026-04-18',
                'completed_at' => '2026-04-15 15:45:00',
                'recommendation' => ReviewRecommendation::Accept,
                'comments_author' => 'All requested ablations are thorough and convincing.',
                'comments_editor' => 'Accept as is.',
            ],
        ]);

        $article = Article::query()->firstOrCreate(
            ['manuscript_id' => $manuscript->id],
            [
                'issue_id' => $issue->id,
                'doi' => '10.1109/CTIS.2026.100204',
                'first_page' => 45,
                'last_page' => 58,
                'published_at' => '2026-06-15',
            ],
        );

        $this->seedArticleReferences($article, [
            ['position' => 1, 'raw_text' => 'B. McMahan, E. Moore, D. Ramage, S. Hampson, and B. A. y Arcas, "Communication-efficient learning of deep networks from decentralized data," in Proc. AISTATS, Apr. 2017, pp. 1273–1282.', 'doi' => null],
            ['position' => 2, 'raw_text' => 'D. Alistarh, D. Grubic, J. Li, R. Tomioka, and M. Vojnovic, "QSGD: Communication-efficient SGD via gradient quantization and encoding," in Adv. Neural Inf. Process. Syst. (NeurIPS), Dec. 2017, pp. 1709–1720.', 'doi' => null],
        ]);

        $this->seedArticleEvents($article, views: 26, downloads: 19);
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Keyword>  $keywords
     */
    private function seedPublishedSevenAuthorPaper(Journal $journal, Issue $issue, array $users, array $keywords): void
    {
        $title = 'Deterministic Sub-Millisecond Network Slicing for 6G Industrial Control Loops';

        $manuscript = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journal->id, 'title' => $title],
            [
                'submitter_id' => $users['author2']->id,
                'abstract' => 'Closed-loop industrial robotics over 6G radio access networks requires deterministic jitter below 200 microseconds. We propose a cross-layer scheduler coordinating time-sensitive networking gates with programmable RAN slices.',
                'status' => ManuscriptStatus::Published,
                'submitted_at' => '2026-01-22 08:00:00',
                'decided_at' => '2026-03-28 13:00:00',
            ],
        );

        $this->attachAuthors($manuscript, [
            ['author_order' => 1, 'user_id' => $users['author2']->id, 'given_name' => 'Wei Ming', 'family_name' => 'Lin', 'affiliation' => 'National University of Singapore', 'is_corresponding' => true],
            ['author_order' => 2, 'user_id' => $users['author1']->id, 'given_name' => 'Channarong', 'family_name' => 'Sok', 'affiliation' => 'Institute of Technology of Cambodia', 'is_corresponding' => false],
            ['author_order' => 3, 'user_id' => $users['author3']->id, 'given_name' => 'Elena', 'family_name' => 'Rostova', 'affiliation' => 'ETH Zurich', 'is_corresponding' => false],
            ['author_order' => 4, 'user_id' => $users['author4']->id, 'given_name' => 'Marcus', 'family_name' => 'Chen', 'affiliation' => 'University of Melbourne', 'is_corresponding' => false],
            ['author_order' => 5, 'user_id' => null, 'given_name' => 'Ananya', 'family_name' => 'Sharma', 'affiliation' => 'IIT Madras, Chennai, India', 'is_corresponding' => false],
            ['author_order' => 6, 'user_id' => null, 'given_name' => 'Mateo', 'family_name' => 'Silva', 'affiliation' => 'University of Sao Paulo, Brazil', 'is_corresponding' => false],
            ['author_order' => 7, 'user_id' => null, 'given_name' => 'Fatima', 'family_name' => 'Al-Mansoor', 'affiliation' => 'KAUST, Thuwal, Saudi Arabia', 'is_corresponding' => false],
        ]);

        $manuscript->keywords()->syncWithoutDetaching([
            $keywords['6G Networks']->id,
            $keywords['Network Slicing']->id,
        ]);

        $this->seedFiles($manuscript, [
            ['version' => 1, 'file_type' => ManuscriptFileType::CameraReady, 'storage_path' => 'manuscripts/6g-slicing/v1/camera-ready.pdf', 'uploaded_at' => '2026-04-05 10:00:00'],
            ['version' => 1, 'file_type' => ManuscriptFileType::Supplement, 'storage_path' => 'manuscripts/6g-slicing/v1/trace-dataset.zip', 'uploaded_at' => '2026-04-05 10:05:00'],
        ]);

        $this->seedReviews($manuscript, [
            [
                'reviewer_id' => $users['reviewer3']->id,
                'round' => 1,
                'invited_at' => '2026-01-25 12:00:00',
                'due_date' => '2026-02-20',
                'completed_at' => '2026-02-18 19:00:00',
                'recommendation' => ReviewRecommendation::Accept,
                'comments_author' => 'Impressive hardware-in-the-loop validation on O-RAN testbed.',
                'comments_editor' => 'Strong fit for Vol. 2 No. 1.',
            ],
        ]);

        $article = Article::query()->firstOrCreate(
            ['manuscript_id' => $manuscript->id],
            [
                'issue_id' => $issue->id,
                'doi' => '10.1109/CJCN.2026.200109',
                'first_page' => 112,
                'last_page' => 126,
                'published_at' => '2026-05-20',
            ],
        );

        $this->seedArticleReferences($article, [
            ['position' => 1, 'raw_text' => '3GPP TS 28.530, "Management and orchestration; Concepts, use cases and requirements," Release 18, 2024.', 'doi' => null],
        ]);

        $this->seedArticleEvents($article, views: 14, downloads: 7);
    }

    /**
     * @param  array<string, Journal>  $journals
     * @param  array<string, User>  $users
     * @param  array<string, Keyword>  $keywords
     */
    private function seedInFlightManuscripts(array $journals, array $users, array $keywords): void
    {
        $accepted = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['intelligent']->id, 'title' => 'Verifiable Inference Proofs for Multi-Tenant Edge AI Services'],
            [
                'submitter_id' => $users['author4']->id,
                'abstract' => 'Multi-tenant edge inference platforms require cryptographic assurance that the declared quantized neural network produced each prediction. We design a succinct lookup-argument zk-SNARK tailored to int8 matrix multiplications.',
                'status' => ManuscriptStatus::Accepted,
                'submitted_at' => '2026-04-03 14:20:00',
                'decided_at' => '2026-05-29 16:00:00',
            ],
        );
        $this->attachAuthors($accepted, [
            ['author_order' => 1, 'user_id' => $users['author4']->id, 'given_name' => 'Marcus', 'family_name' => 'Chen', 'affiliation' => 'University of Melbourne', 'is_corresponding' => true],
        ]);
        $accepted->keywords()->syncWithoutDetaching([$keywords['Zero-Knowledge Proofs']->id, $keywords['Edge Computing']->id]);

        $underReview = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['communications']->id, 'title' => 'Energy-Proportional Beamforming for LEO Satellite Mega-Constellations'],
            [
                'submitter_id' => $users['author1']->id,
                'abstract' => 'Low-Earth-orbit satellite payloads face tight thermal and solar power budgets during eclipse transitions. This work formulates an online Lyapunov optimization framework for beam-hopping power allocation.',
                'status' => ManuscriptStatus::UnderReview,
                'submitted_at' => '2026-05-10 07:45:00',
                'decided_at' => null,
            ],
        );
        $this->attachAuthors($underReview, [
            ['author_order' => 1, 'user_id' => $users['author1']->id, 'given_name' => 'Channarong', 'family_name' => 'Sok', 'affiliation' => 'Institute of Technology of Cambodia', 'is_corresponding' => true],
        ]);
        $underReview->keywords()->syncWithoutDetaching([$keywords['6G Networks']->id, $keywords['Energy Efficiency']->id]);
        $this->seedReviews($underReview, [
            [
                'reviewer_id' => $users['reviewer1']->id,
                'round' => 1,
                'invited_at' => '2026-05-12 09:00:00',
                'due_date' => '2026-06-05',
                'completed_at' => '2026-06-01 10:30:00',
                'recommendation' => ReviewRecommendation::MinorRevision,
                'comments_author' => 'Compare against orbital-handover baselines under rain fade.',
                'comments_editor' => null,
            ],
            [
                'reviewer_id' => $users['reviewer3']->id,
                'round' => 1,
                'invited_at' => '2026-05-12 09:00:00',
                'due_date' => '2026-06-01',
                'completed_at' => null,
                'recommendation' => null,
                'comments_author' => null,
                'comments_editor' => null,
            ],
        ]);

        $revision = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['intelligent']->id, 'title' => 'Linear-Attention State-Space Models for Long-Horizon Telemetry Anomaly Detection'],
            [
                'submitter_id' => $users['author3']->id,
                'abstract' => 'High-frequency spacecraft telemetry spans millions of samples per orbit. We evaluate selective state-space models against sparse transformers on six public anomaly benchmarks.',
                'status' => ManuscriptStatus::Revision,
                'submitted_at' => '2026-04-18 15:10:00',
                'decided_at' => null,
            ],
        );
        $this->attachAuthors($revision, [
            ['author_order' => 1, 'user_id' => $users['author3']->id, 'given_name' => 'Elena', 'family_name' => 'Rostova', 'affiliation' => 'ETH Zurich', 'is_corresponding' => true],
        ]);
        $revision->keywords()->syncWithoutDetaching([$keywords['Transformer Architectures']->id]);

        $rejected = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['intelligent']->id, 'title' => 'Heuristic Thresholding for Uncalibrated Vibration Sensors'],
            [
                'submitter_id' => $users['author2']->id,
                'abstract' => 'An empirical comparison of fixed Z-score thresholds on synthetic vibration logs without noise calibration.',
                'status' => ManuscriptStatus::Rejected,
                'submitted_at' => '2026-03-04 12:00:00',
                'decided_at' => '2026-04-01 09:45:00',
            ],
        );
        $this->attachAuthors($rejected, [
            ['author_order' => 1, 'user_id' => $users['author2']->id, 'given_name' => 'Wei Ming', 'family_name' => 'Lin', 'affiliation' => 'National University of Singapore', 'is_corresponding' => true],
        ]);
        $this->seedReviews($rejected, [
            [
                'reviewer_id' => $users['reviewer2']->id,
                'round' => 1,
                'invited_at' => '2026-03-06 10:00:00',
                'due_date' => '2026-03-27',
                'completed_at' => '2026-03-25 11:20:00',
                'recommendation' => ReviewRecommendation::Reject,
                'comments_author' => 'Lacks real-world dataset validation and novelty over standard statistical process control.',
                'comments_editor' => 'Insufficient technical depth for publication.',
            ],
        ]);

        $submitted = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['communications']->id, 'title' => 'Cross-Domain Routing Stability in Multi-AS Programmable Networks'],
            [
                'submitter_id' => $users['author4']->id,
                'abstract' => 'We analyze BGP policy oscillations when autonomous systems deploy intent-based P4 telemetry loops.',
                'status' => ManuscriptStatus::Submitted,
                'submitted_at' => '2026-06-01 18:05:00',
                'decided_at' => null,
            ],
        );
        $this->attachAuthors($submitted, [
            ['author_order' => 1, 'user_id' => $users['author4']->id, 'given_name' => 'Marcus', 'family_name' => 'Chen', 'affiliation' => 'University of Melbourne', 'is_corresponding' => true],
        ]);

        $draft = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['intelligent']->id, 'title' => 'Hardware-Software Co-Design for Ternary Weight Accelerators'],
            [
                'submitter_id' => $users['author1']->id,
                'abstract' => 'Working draft exploring FPGA systolic arrays for {-1, 0, +1} quantized language model inference.',
                'status' => ManuscriptStatus::Draft,
                'submitted_at' => null,
                'decided_at' => null,
            ],
        );
        $this->attachAuthors($draft, [
            ['author_order' => 1, 'user_id' => $users['author1']->id, 'given_name' => 'Channarong', 'family_name' => 'Sok', 'affiliation' => 'Institute of Technology of Cambodia', 'is_corresponding' => true],
        ]);

        $withdrawn = Manuscript::query()->firstOrCreate(
            ['journal_id' => $journals['communications']->id, 'title' => 'Preliminary Optical Interconnect Survey for Campus Data Centers'],
            [
                'submitter_id' => $users['author2']->id,
                'abstract' => 'Withdrawn submission pending updated optical transceiver measurements.',
                'status' => ManuscriptStatus::Withdrawn,
                'submitted_at' => '2026-03-11 10:15:00',
                'decided_at' => '2026-03-18 14:00:00',
            ],
        );
        $this->attachAuthors($withdrawn, [
            ['author_order' => 1, 'user_id' => $users['author2']->id, 'given_name' => 'Wei Ming', 'family_name' => 'Lin', 'affiliation' => 'National University of Singapore', 'is_corresponding' => true],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $authors
     */
    private function attachAuthors(Manuscript $manuscript, array $authors): void
    {
        foreach ($authors as $author) {
            ManuscriptAuthor::query()->firstOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'author_order' => $author['author_order'],
                ],
                [
                    'user_id' => $author['user_id'],
                    'given_name' => $author['given_name'],
                    'family_name' => $author['family_name'],
                    'affiliation' => $author['affiliation'],
                    'is_corresponding' => $author['is_corresponding'],
                ],
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $files
     */
    private function seedFiles(Manuscript $manuscript, array $files): void
    {
        foreach ($files as $file) {
            ManuscriptFile::query()->firstOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'version' => $file['version'],
                    'storage_path' => $file['storage_path'],
                ],
                [
                    'file_type' => $file['file_type'],
                    'uploaded_at' => $file['uploaded_at'],
                ],
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $reviews
     */
    private function seedReviews(Manuscript $manuscript, array $reviews): void
    {
        foreach ($reviews as $review) {
            Review::query()->firstOrCreate(
                [
                    'manuscript_id' => $manuscript->id,
                    'reviewer_id' => $review['reviewer_id'],
                    'round' => $review['round'],
                ],
                [
                    'invited_at' => $review['invited_at'],
                    'due_date' => $review['due_date'],
                    'completed_at' => $review['completed_at'],
                    'recommendation' => $review['recommendation'],
                    'comments_author' => $review['comments_author'],
                    'comments_editor' => $review['comments_editor'],
                ],
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $references
     */
    private function seedArticleReferences(Article $article, array $references): void
    {
        foreach ($references as $reference) {
            ArticleReference::query()->firstOrCreate(
                [
                    'article_id' => $article->id,
                    'position' => $reference['position'],
                ],
                [
                    'raw_text' => $reference['raw_text'],
                    'doi' => $reference['doi'],
                ],
            );
        }
    }

    private function seedArticleEvents(Article $article, int $views, int $downloads): void
    {
        if ($article->events()->exists()) {
            return;
        }

        $baseTime = now()->subDays(10);
        for ($i = 0; $i < $views; $i++) {
            ArticleEvent::query()->create([
                'article_id' => $article->id,
                'event_type' => ArticleEventType::View,
                'created_at' => $baseTime->copy()->addHours($i * 4),
            ]);
        }

        for ($i = 0; $i < $downloads; $i++) {
            ArticleEvent::query()->create([
                'article_id' => $article->id,
                'event_type' => ArticleEventType::Download,
                'created_at' => $baseTime->copy()->addHours($i * 6 + 1),
            ]);
        }
    }
}
