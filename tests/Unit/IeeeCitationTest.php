<?php

namespace Tests\Unit;

use App\Models\Article;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\ManuscriptAuthor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IeeeCitationTest extends TestCase
{
    public function test_user_normalizes_email_and_computes_full_name(): void
    {
        $user = new User([
            'given_name' => 'Channarong',
            'family_name' => 'Sok',
            'email' => '  Channarong.Sok@CAMNOI.org ',
        ]);

        $this->assertSame('channarong.sok@camnoi.org', $user->email);
        $this->assertSame('Channarong Sok', $user->name);
        $this->assertSame('string', $user->getKeyType());
        $this->assertFalse($user->getIncrementing());
    }

    public function test_ieee_citation_formatting_handles_author_counts_and_optional_fields(): void
    {
        $single = $this->makeArticle([
            ['given_name' => 'Channarong', 'family_name' => 'Sok'],
        ], '2026-06-15', 1, 14, '10.1109/CTIS.2026.100101');

        $this->assertSame(
            'C. Sok, “Adaptive Consensus,” Camnoi Trans. Intell. Syst., vol. 1, no. 2, pp. 1–14, June 2026, doi: 10.1109/CTIS.2026.100101.',
            $single->ieee_citation
        );

        $two = $this->makeArticle([
            ['given_name' => 'Channarong', 'family_name' => 'Sok'],
            ['given_name' => 'Wei Ming', 'family_name' => 'Lin'],
        ], '2026-03-15', null, null, null);

        $this->assertSame(
            'C. Sok and W. M. Lin, “Adaptive Consensus,” Camnoi Trans. Intell. Syst., vol. 1, no. 2, Mar. 2026.',
            $two->formatIeeeCitation()
        );

        $three = $this->makeArticle([
            ['given_name' => 'Elena', 'family_name' => 'Rostova'],
            ['given_name' => 'Marcus', 'family_name' => 'Chen'],
            ['given_name' => 'Hiroshi', 'family_name' => 'Tanaka'],
        ], '2026-05-01', 45, 58, null);

        $this->assertSame(
            'E. Rostova, M. Chen, and H. Tanaka, “Adaptive Consensus,” Camnoi Trans. Intell. Syst., vol. 1, no. 2, pp. 45–58, May 2026.',
            $three->formatIeeeCitation()
        );

        $seven = $this->makeArticle([
            ['given_name' => 'Wei Ming', 'family_name' => 'Lin'],
            ['given_name' => 'Channarong', 'family_name' => 'Sok'],
            ['given_name' => 'Elena', 'family_name' => 'Rostova'],
            ['given_name' => 'Marcus', 'family_name' => 'Chen'],
            ['given_name' => 'Ananya', 'family_name' => 'Sharma'],
            ['given_name' => 'Mateo', 'family_name' => 'Silva'],
            ['given_name' => 'Fatima', 'family_name' => 'Al-Mansoor'],
        ], '2026-07-10', 112, 126, '10.1109/CJCN.2026.200109');

        $this->assertSame(
            'W. M. Lin et al., “Adaptive Consensus,” Camnoi Trans. Intell. Syst., vol. 1, no. 2, pp. 112–126, July 2026, doi: 10.1109/CJCN.2026.200109.',
            $seven->formatIeeeCitation()
        );
    }

    /**
     * @param  list<array{given_name: string, family_name: string}>  $authorSpecs
     */
    private function makeArticle(
        array $authorSpecs,
        string $pubDate,
        ?int $firstPage,
        ?int $lastPage,
        ?string $doi,
    ): Article {
        $journal = new Journal([
            'title' => 'Camnoi Transactions on Intelligent Systems',
            'abbrev_title' => 'Camnoi Trans. Intell. Syst.',
        ]);

        $issue = new Issue([
            'volume' => 1,
            'number' => 2,
            'pub_date' => Carbon::parse($pubDate),
        ]);
        $issue->setRelation('journal', $journal);

        $authors = new Collection(array_map(
            fn (array $spec, int $index): ManuscriptAuthor => new ManuscriptAuthor([
                'author_order' => $index + 1,
                'given_name' => $spec['given_name'],
                'family_name' => $spec['family_name'],
            ]),
            $authorSpecs,
            array_keys($authorSpecs),
        ));

        $manuscript = new Manuscript([
            'title' => 'Adaptive Consensus',
        ]);
        $manuscript->setRelation('authors', $authors);

        $article = new Article([
            'doi' => $doi,
            'first_page' => $firstPage,
            'last_page' => $lastPage,
        ]);
        $article->setRelation('manuscript', $manuscript);
        $article->setRelation('issue', $issue);

        return $article;
    }
}
