<?php

namespace Database\Seeders;

use App\Enums\CommitteeGroup;
use App\Enums\DateStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Conference;
use App\Models\Discipline;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\NewsArticle;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class MvpSeeder extends Seeder
{
    public function run(): void
    {
        $rupp = Institution::firstOrCreate(
            ['domain' => 'rupp.edu.kh'],
            ['name' => 'Royal University of Phnom Penh', 'country' => 'Cambodia']
        );

        User::firstOrCreate(
            ['email' => 'editor@camnoi.org'],
            [
                'name' => 'Dr. Sokha Chan',
                'password' => 'password123',
                'institution_id' => $rupp->id,
                'department' => 'Computer Science',
                'role' => UserRole::Editor,
            ]
        );

        $journals = [
            'camnoi-science-technology' => [
                'name' => 'CAMNOI Journal of Science & Technology',
                'description' => 'Peer-reviewed research in artificial intelligence, data science, cybersecurity, and computing systems.',
            ],
            'camnoi-engineering-energy' => [
                'name' => 'CAMNOI Journal of Engineering & Energy',
                'description' => 'Applied engineering, renewable energy grids, smart materials, and sustainable infrastructure.',
            ],
            'camnoi-medicine-health' => [
                'name' => 'CAMNOI Journal of Medicine & Public Health',
                'description' => 'Clinical decision support, epidemiology, digital health, and community healthcare systems.',
            ],
            'camnoi-health-environment' => [
                'name' => 'CAMNOI Journal of Health & Environment',
                'description' => 'Climate resilience, water governance, biodiversity conservation, and environmental monitoring.',
            ],
            'camnoi-social-sciences' => [
                'name' => 'CAMNOI Journal of Social Sciences & Education',
                'description' => 'Digital inclusion, higher education, regional policy, and socioeconomic development.',
            ],
            'camnoi-business-innovation' => [
                'name' => 'CAMNOI Journal of Business & Innovation',
                'description' => 'Digital transformation, entrepreneurship, sustainable supply chains, and organizational strategy.',
            ],
        ];

        $journalModels = [];
        foreach ($journals as $slug => $meta) {
            $journalModels[$slug] = Journal::firstOrCreate(
                ['slug' => $slug],
                ['name' => $meta['name'], 'description' => $meta['description']]
            );
        }

        $disciplines = [
            ['slug' => 'computer-science', 'name' => 'Computer science', 'focus' => 'AI, data science & computing'],
            ['slug' => 'engineering-technology', 'name' => 'Engineering & technology', 'focus' => 'Systems, materials & innovation'],
            ['slug' => 'medicine-health', 'name' => 'Medicine & health', 'focus' => 'Clinical research & public health'],
            ['slug' => 'environmental-science', 'name' => 'Environmental science', 'focus' => 'Climate, ecology & sustainability'],
            ['slug' => 'social-sciences', 'name' => 'Social sciences', 'focus' => 'Society, education & economics'],
            ['slug' => 'business-management', 'name' => 'Business & management', 'focus' => 'Organizations, markets & strategy'],
        ];

        $disciplineModels = [];
        foreach ($disciplines as $discipline) {
            $disciplineModels[$discipline['slug']] = Discipline::firstOrCreate(
                ['slug' => $discipline['slug']],
                ['name' => $discipline['name'], 'focus' => $discipline['focus']]
            );
        }

        $aiTag = Tag::firstOrCreate(['slug' => 'artificial-intelligence'], ['name' => 'Artificial intelligence']);
        $healthTag = Tag::firstOrCreate(['slug' => 'digital-health'], ['name' => 'Digital health']);

        $pub = Publication::firstOrCreate(
            ['slug' => 'explainable-ai-clinical-decision-making'],
            [
                'journal_id' => $journalModels['camnoi-science-technology']->id,
                'discipline_id' => $disciplineModels['computer-science']->id,
                'title' => 'Explainable AI for trustworthy clinical decision-making',
                'abstract' => 'A human-centered framework that makes clinical AI predictions more transparent, reliable, and actionable for healthcare professionals.',
                'authors_display' => 'S. Chen, M. Rahman & L. Sok',
                'primary_affiliation' => 'National University of Singapore',
                'doi' => '10.0000/camnoi.2026.0128',
                'citations_count' => 128,
                'open_access' => true,
                'published_on' => now()->subDays(10),
            ]
        );
        $pub->tags()->syncWithoutDetaching([$aiTag->id, $healthTag->id]);

        $conference = Conference::firstOrCreate(
            ['slug' => 'camnoi-2026'],
            [
                'name' => 'CAMNOI Conference 2026',
                'full_name' => '2026 CAMNOI International Conference on Research, Innovation & Sustainable Development',
                'tagline' => 'A peer-reviewed forum in Phnom Penh connecting researchers, industry, and policymakers across Southeast Asia.',
                'venue' => 'Phnom Penh, Cambodia',
                'format' => 'Hybrid: on-site and online',
                'start_date' => '2026-12-18',
                'end_date' => '2026-12-20',
                'registration_closes_at' => '2026-12-14 23:59:59',
                'is_active' => true,
            ]
        );

        if ($conference->importantDates()->count() === 0) {
            $conference->importantDates()->createMany([
                [
                    'label' => 'Paper submission opens',
                    'date_display' => '1 October 2026',
                    'due_date' => '2026-10-01',
                    'status' => DateStatus::Completed,
                    'description' => 'Full manuscripts accepted through the submission portal.',
                    'sort_order' => 1,
                ],
                [
                    'label' => 'Registration closes',
                    'date_display' => '14 December 2026',
                    'due_date' => '2026-12-14',
                    'status' => DateStatus::ClosingSoon,
                    'description' => 'At least one author must register for each accepted paper.',
                    'sort_order' => 2,
                ],
            ]);
        }

        if ($conference->programSessions()->count() === 0) {
            $conference->programSessions()->createMany([
                [
                    'day_key' => 'day-1',
                    'day_label' => 'Day 1 · 18 Dec',
                    'session_date' => '2026-12-18',
                    'start_time' => '09:00',
                    'title' => 'Opening ceremony',
                    'speaker' => 'Conference chairs',
                    'session_type' => SessionType::Ceremony,
                    'sort_order' => 1,
                ],
            ]);
        }

        if ($conference->committeeMembers()->count() === 0) {
            $conference->committeeMembers()->createMany([
                [
                    'group_type' => CommitteeGroup::Chairs,
                    'name' => 'Dr. Sokha Chan',
                    'role' => 'General chair',
                    'affiliation' => 'Royal University of Phnom Penh',
                    'sort_order' => 1,
                ],
            ]);
        }

        NewsArticle::firstOrCreate(
            ['slug' => 'program-announced'],
            [
                'conference_id' => $conference->id,
                'title' => 'Conference program announced',
                'category' => 'Program',
                'summary' => 'Three days of keynotes, technical sessions, and workshops are now published.',
                'body' => ['The full three-day program is now available.'],
                'published_on' => now()->subDays(2),
            ]
        );
    }
}
