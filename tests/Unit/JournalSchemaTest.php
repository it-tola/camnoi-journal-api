<?php

namespace Tests\Unit;

use App\Enums\ArticleEventType;
use App\Enums\ManuscriptFileType;
use App\Enums\ManuscriptStatus;
use App\Enums\ReviewRecommendation;
use App\Enums\UserRole as UserRoleEnum;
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
use App\Models\UserRole;
use Illuminate\Database\Connection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

class JournalSchemaTest extends TestCase
{
    public function test_migrations_compile_cleanly_for_mysql_with_uuid_ids_and_no_db_enum_types(): void
    {
        $connection = new class(fn (): PDO => throw new \RuntimeException('PDO should not be called in pretend mode'), 'laravel', '', ['driver' => 'mysql']) extends MySqlConnection
        {
            public function getServerVersion(): string
            {
                return '8.4.0';
            }

            public function isMaria(): bool
            {
                return false;
            }
        };

        $queries = $this->runAllMigrationsPretend($connection);
        $sql = implode("\n", $queries);

        $this->assertNotEmpty($queries);
        $this->assertStringNotContainsStringIgnoringCase('create type ', $sql);
        $this->assertStringNotContainsStringIgnoringCase(' enum(', $sql);

        $uuidTables = [
            'users',
            'user_roles',
            'journals',
            'issues',
            'manuscripts',
            'manuscript_authors',
            'keywords',
            'manuscript_files',
            'reviews',
            'articles',
            'article_references',
            'article_events',
        ];

        foreach ($uuidTables as $table) {
            $this->assertMatchesRegularExpression(
                sprintf('/create table `%s` \(`id` char\(36\) not null/i', preg_quote($table, '/')),
                $sql,
                "Expected {$table}.id to be UUID char(36) in MySQL."
            );
        }

        $this->assertMatchesRegularExpression(
            '/create table `personal_access_tokens` .*`tokenable_id` char\(36\) not null/i',
            $sql
        );
        $this->assertMatchesRegularExpression(
            '/create table `sessions` .*`user_id` char\(36\) null/i',
            $sql
        );
        $this->assertMatchesRegularExpression(
            '/create table `manuscript_keywords` \(`manuscript_id` char\(36\) not null, `keyword_id` char\(36\) not null/i',
            $sql
        );
        $this->assertMatchesRegularExpression(
            '/alter table `manuscripts` add fulltext `manuscripts_title_abstract_fulltext`/i',
            $sql
        );
        $this->assertStringContainsString('user_roles_user_id_role_unique', $sql);
        $this->assertStringContainsString('issues_journal_id_volume_number_unique', $sql);
        $this->assertStringContainsString('manuscripts_journal_id_status_index', $sql);
        $this->assertStringContainsString('manuscript_authors_manuscript_id_author_order_unique', $sql);
        $this->assertStringContainsString('reviews_manuscript_id_reviewer_id_round_unique', $sql);
        $this->assertStringContainsString('articles_manuscript_id_unique', $sql);
        $this->assertStringContainsString('article_references_article_id_position_unique', $sql);
        $this->assertStringContainsString('article_events_article_id_event_type_created_at_index', $sql);
        $this->assertStringContainsString('chk_issues_volume', $sql);
        $this->assertStringContainsString('chk_issues_number', $sql);
        $this->assertStringContainsString('chk_manuscript_authors_order', $sql);
        $this->assertStringContainsString('chk_articles_pages', $sql);
        $this->assertStringContainsString('chk_article_references_position', $sql);
    }

    public function test_migrations_compile_cleanly_for_postgres_and_sqlite(): void
    {
        $postgres = new class(fn (): PDO => throw new \RuntimeException('PDO should not be called in pretend mode'), 'laravel', '', ['driver' => 'pgsql']) extends PostgresConnection
        {
            public function getServerVersion(): string
            {
                return '16.0';
            }
        };

        $pgSql = implode("\n", $this->runAllMigrationsPretend($postgres));
        $this->assertStringNotContainsStringIgnoringCase('create type ', $pgSql);
        $this->assertMatchesRegularExpression('/create table "journals" \("id" uuid not null/i', $pgSql);
        $this->assertStringContainsString('to_tsvector', $pgSql);

        $sqlite = new class(fn (): PDO => throw new \RuntimeException('PDO should not be called in pretend mode'), ':memory:', '', ['driver' => 'sqlite']) extends SQLiteConnection
        {
            public function getServerVersion(): string
            {
                return '3.45.0';
            }
        };

        $sqliteSql = implode("\n", $this->runAllMigrationsPretend($sqlite));
        $this->assertStringContainsString('create table "journals"', $sqliteSql);
        $this->assertStringNotContainsStringIgnoringCase('fulltext', $sqliteSql);
    }

    public function test_all_domain_models_use_uuid_primary_keys_and_valid_factories(): void
    {
        $models = [
            User::class,
            UserRole::class,
            Journal::class,
            Issue::class,
            Manuscript::class,
            ManuscriptAuthor::class,
            Keyword::class,
            ManuscriptFile::class,
            Review::class,
            Article::class,
            ArticleReference::class,
            ArticleEvent::class,
        ];

        foreach ($models as $modelClass) {
            $instance = new $modelClass;
            $this->assertSame('string', $instance->getKeyType(), "{$modelClass} should use string UUID key type.");
            $this->assertFalse($instance->getIncrementing(), "{$modelClass} should not use incrementing IDs.");
        }

        $uuid = (string) Str::uuid();
        $user = User::factory()->make();
        $journal = Journal::factory()->make();
        $issue = Issue::factory()->make(['journal_id' => $uuid]);
        $manuscript = Manuscript::factory()->make(['journal_id' => $uuid, 'submitter_id' => $uuid]);
        $author = ManuscriptAuthor::factory()->make(['manuscript_id' => $uuid, 'user_id' => $uuid]);
        $keyword = Keyword::factory()->make();
        $file = ManuscriptFile::factory()->make(['manuscript_id' => $uuid]);
        $review = Review::factory()->make(['manuscript_id' => $uuid, 'reviewer_id' => $uuid]);
        $article = Article::factory()->make(['manuscript_id' => $uuid, 'issue_id' => $uuid]);
        $reference = ArticleReference::factory()->make(['article_id' => $uuid]);
        $event = ArticleEvent::factory()->make(['article_id' => $uuid]);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $user->orcid);
        $this->assertNotEmpty($journal->abbrev_title);
        $this->assertGreaterThan(0, $issue->volume);
        $this->assertSame(ManuscriptStatus::Submitted, $manuscript->status);
        $this->assertGreaterThan(0, $author->author_order);
        $this->assertNotEmpty($keyword->term);
        $this->assertSame(ManuscriptFileType::Manuscript, $file->file_type);
        $this->assertSame(ReviewRecommendation::MinorRevision, $review->recommendation);
        $this->assertGreaterThanOrEqual($article->first_page, $article->last_page);
        $this->assertGreaterThan(0, $reference->position);
        $this->assertInstanceOf(ArticleEventType::class, $event->event_type);

        $roleModel = new UserRole(['user_id' => $uuid, 'role' => UserRoleEnum::Editor]);
        $this->assertSame(UserRoleEnum::Editor, $roleModel->role);
    }

    /**
     * @return list<string>
     */
    private function runAllMigrationsPretend(Connection $connection): array
    {
        $driver = $connection->getDriverName();
        config()->set('database.default', $driver);

        $connection->useDefaultSchemaGrammar();
        DB::swap(new class($connection)
        {
            public function __construct(private Connection $connection) {}

            public function connection(?string $name = null): Connection
            {
                return $this->connection;
            }

            public function __call(string $method, array $parameters): mixed
            {
                return $this->connection->{$method}(...$parameters);
            }
        });
        Schema::clearResolvedInstances();

        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);

        $log = $connection->pretend(function () use ($files): void {
            foreach ($files as $file) {
                $migration = require $file;
                $migration->up();
            }

            foreach (array_reverse($files) as $file) {
                $migration = require $file;
                $migration->down();
            }
        });

        DB::clearResolvedInstances();
        Schema::clearResolvedInstances();

        return array_column($log, 'query');
    }
}
