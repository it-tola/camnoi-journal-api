<?php

namespace Database\Seeders;

use App\Enums\CommitteeGroup;
use App\Enums\DateStatus;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Models\Conference;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\NewsArticle;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $journals = collect([
            'CAMNOI Journal of Science & Technology',
            'CAMNOI Journal of Social Sciences',
            'CAMNOI Journal of Health & Environment',
        ])->mapWithKeys(fn(string $name) => [
            $name => Journal::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]),
        ]);

        $disciplines = collect([
            ['Computer science', 'AI, data science & computing'],
            ['Engineering & technology', 'Systems, materials & innovation'],
            ['Medicine & health', 'Clinical research & public health'],
            ['Environmental science', 'Climate, ecology & sustainability'],
            ['Social sciences', 'Society, education & economics'],
            ['Business & management', 'Organizations, markets & strategy'],
        ])->mapWithKeys(fn(array $item) => [
            $item[0] => Discipline::firstOrCreate(
                ['slug' => Str::slug($item[0])],
                ['name' => $item[0], 'focus' => $item[1]]
            ),
        ]);

        $samplePublications = [
            [
                'slug' => 'explainable-ai-clinical-decision-making',
                'title' => 'Explainable AI for trustworthy clinical decision-making',
                'discipline' => 'Computer science',
                'journal' => 'CAMNOI Journal of Science & Technology',
                'authors' => 'S. Chen, M. Rahman & L. Sok',
                'affiliation' => 'National University of Singapore',
                'doi' => '10.0000/camnoi.2026.0128',
                'citations' => 128,
                'open_access' => true,
                'abstract' => 'A human-centered framework that makes clinical AI predictions more transparent, reliable, and actionable for healthcare professionals.',
                'tags' => ['Artificial intelligence', 'Digital health'],
            ],
            [
                'slug' => 'climate-resilience-mekong-river-basin',
                'title' => 'Building climate resilience in the Mekong River Basin',
                'discipline' => 'Environmental science',
                'journal' => 'CAMNOI Journal of Health & Environment',
                'authors' => 'D. Phan, R. Lim & A. Nguyen',
                'affiliation' => 'Royal University of Phnom Penh',
                'doi' => '10.0000/camnoi.2026.0086',
                'citations' => 86,
                'open_access' => true,
                'abstract' => 'An integrated assessment of community-led adaptation and water governance across a rapidly changing transboundary ecosystem.',
                'tags' => ['Climate resilience', 'Sustainability'],
            ],
        ];

        foreach ($samplePublications as $item) {
            $publication = Publication::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'journal_id' => $journals[$item['journal']]->id,
                    'discipline_id' => $disciplines[$item['discipline']]->id,
                    'title' => $item['title'],
                    'abstract' => $item['abstract'],
                    'authors_display' => $item['authors'],
                    'primary_affiliation' => $item['affiliation'],
                    'doi' => $item['doi'],
                    'citations_count' => $item['citations'],
                    'open_access' => $item['open_access'],
                    'published_on' => now(),
                ]
            );

            $tagIds = collect($item['tags'])->map(fn(string $tagName) => Tag::firstOrCreate(
                ['slug' => Str::slug($tagName)],
                ['name' => $tagName]
            )->id);

            $publication->tags()->syncWithoutDetaching($tagIds);
        }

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
                ['label' => 'Paper submission opens', 'date_display' => '1 October 2026', 'status' => DateStatus::Completed, 'description' => 'Full manuscripts accepted through the submission portal.', 'sort_order' => 1],
                ['label' => 'Registration closes', 'date_display' => '14 December 2026', 'status' => DateStatus::ClosingSoon, 'description' => 'At least one author must register for each accepted paper.', 'sort_order' => 2],
                ['label' => 'Conference dates', 'date_display' => '18-20 December 2026', 'status' => DateStatus::Upcoming, 'description' => 'Three days of keynotes, sessions, and workshops.', 'sort_order' => 3],
            ]);
        }

        if ($conference->programSessions()->count() === 0) {
            $conference->programSessions()->createMany([
                ['day_key' => 'day-1', 'day_label' => 'Day 1 · 18 Dec', 'start_time' => '09:00', 'title' => 'Opening ceremony', 'speaker' => 'Conference chairs', 'session_type' => SessionType::Ceremony, 'sort_order' => 1],
                ['day_key' => 'day-1', 'day_label' => 'Day 1 · 18 Dec', 'start_time' => '10:00', 'title' => 'Keynote: Resilient energy grids for Southeast Asia', 'speaker' => 'Dr. Elena Vance', 'session_type' => SessionType::Keynote, 'sort_order' => 2],
            ]);
        }

        if ($conference->committeeMembers()->count() === 0) {
            $conference->committeeMembers()->createMany([
                ['group_type' => CommitteeGroup::Speakers, 'name' => 'Dr. Elena Vance', 'role' => 'Keynote speaker', 'affiliation' => 'University of Surrey', 'sort_order' => 1],
                ['group_type' => CommitteeGroup::Chairs, 'name' => 'Dr. Sokha Chan', 'role' => 'General chair', 'affiliation' => 'Royal University of Phnom Penh', 'sort_order' => 2],
            ]);
        }

        NewsArticle::firstOrCreate(
            ['slug' => 'program-announced'],
            [
                'conference_id' => $conference->id,
                'title' => 'Conference program announced',
                'category' => 'Program',
                'summary' => 'Three days of keynotes, technical sessions, and workshops are now published.',
                'body' => ['The full three-day program is now available, with keynote talks, parallel technical sessions, and a closing panel.'],
                'published_on' => now(),
            ]
        );

        User::updateOrCreate(
            [
                'email' => 'virachamreun@gmail.com'
            ],
            [
                'name' => 'Chamreun Vira',
                'password' => Hash::make('Vira168168'),
                'department' => 'Computer Science',
                'role' => UserRole::Admin->value
            ]
        );
    }
}
