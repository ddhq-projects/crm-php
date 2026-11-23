<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyMigrationTest extends TestCase
{
    private string $databasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databasePath = storage_path('framework/testing/legacy-'.uniqid('', true).'.sqlite');
        touch($this->databasePath);

        config([
            'database.connections.legacy' => [
                'driver' => 'sqlite',
                'database' => $this->databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge('legacy');
    }

    protected function tearDown(): void
    {
        DB::purge('legacy');
        @unlink($this->databasePath);

        parent::tearDown();
    }

    public function test_migrations_keep_legacy_rows_and_move_deals_into_cases(): void
    {
        $this->createLegacySchema();
        $this->insertLegacyRows();

        $exitCode = Artisan::call('migrate', ['--database' => 'legacy', '--force' => true]);

        $this->assertSame(0, $exitCode, Artisan::output());

        $user = DB::connection('legacy')->table('users')->where('id', 7)->first();
        $this->assertNotNull($user);
        $this->assertSame('Legacy Admin', $user->name);
        $this->assertSame('2024-01-02 03:04:05', $user->created_at);
        $this->assertNull($user->password);

        $case = DB::connection('legacy')->table('cases')->where('id', 11)->first();
        $this->assertNotNull($case);
        $this->assertSame('Old issue', $case->title);
        $this->assertSame('issue', $case->kind);
        $this->assertSame('in_progress', $case->status);
        $this->assertSame('high', $case->priority);
        $this->assertSame('2024-02-01', $case->due_date);
        $this->assertEquals(12.5, (float) $case->amount);
        $this->assertSame('2024-01-05 06:07:08', $case->created_at);
        $this->assertSame(3, $case->customer_id);

        $this->assertSame(1, DB::connection('legacy')->table('case_contacts')->count());
        $this->assertSame(5, DB::connection('legacy')->table('contacts')->value('id'));

        $imported = DB::connection('legacy')->table('cases')->where('title', 'Won deal')->first();
        $this->assertNotNull($imported);
        $this->assertSame('lead', $imported->kind);
        $this->assertSame('resolved', $imported->status);
        $this->assertSame('normal', $imported->priority);
        $this->assertSame('2024-03-01', $imported->due_date);
        $this->assertEquals(999.5, (float) $imported->amount);
        $this->assertSame('from deals', $imported->description);
        $this->assertSame('2023-05-06 07:08:09', $imported->created_at);

        $this->assertFalse(DB::connection('legacy')->getSchemaBuilder()->hasTable('deals'));
        $this->assertSame(2, DB::connection('legacy')->table('cases')->count());

        $this->assertSame(1, DB::connection('legacy')->table('deal_activity')->count());
        $this->assertTrue((bool) DB::connection('legacy')->table('plugins')->where('slug', 'deal-activity')->value('enabled'));

        $schema = DB::connection('legacy')->getSchemaBuilder();
        $this->assertTrue($schema->hasTable('customers'));
        $this->assertFalse($schema->hasTable('clients'));
        $this->assertTrue($schema->hasColumns('contacts', ['customer_id']));
        $this->assertTrue($schema->hasColumns('cases', ['customer_id']));
        $this->assertSame(3, DB::connection('legacy')->table('contacts')->value('customer_id'));

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'legacy', '--force' => true]));
        $this->assertSame(2, DB::connection('legacy')->table('cases')->count());
    }

    public function test_the_rename_migration_rolls_back_to_the_legacy_names(): void
    {
        $this->createLegacySchema();
        $this->insertLegacyRows();

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'legacy', '--force' => true]));

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'legacy', '--step' => 1, '--force' => true]));

        $schema = DB::connection('legacy')->getSchemaBuilder();

        $this->assertTrue($schema->hasTable('clients'));
        $this->assertFalse($schema->hasTable('customers'));
        $this->assertTrue($schema->hasColumns('contacts', ['client_id']));
        $this->assertTrue($schema->hasColumns('cases', ['client_id']));

        $connection = DB::connection('legacy');
        $this->assertSame('Acme Industries', $connection->table('clients')->where('id', 3)->value('name'));
        $this->assertSame(3, $connection->table('cases')->where('id', 11)->value('client_id'));
        $this->assertSame(3, $connection->table('contacts')->where('id', 5)->value('client_id'));
    }

    public function test_migrations_build_a_complete_schema_on_an_empty_database(): void
    {
        $exitCode = Artisan::call('migrate', ['--database' => 'legacy', '--force' => true]);

        $this->assertSame(0, $exitCode, Artisan::output());

        $schema = DB::connection('legacy')->getSchemaBuilder();

        foreach (['users', 'customers', 'contacts', 'cases', 'case_contacts', 'plugins', 'sessions'] as $table) {
            $this->assertTrue($schema->hasTable($table), $table.' should exist');
        }

        $this->assertFalse($schema->hasTable('clients'));
        $this->assertTrue($schema->hasColumns('users', ['password', 'remember_token']));
        $this->assertTrue($schema->hasColumns('contacts', ['customer_id']));
        $this->assertTrue($schema->hasColumns('cases', ['customer_id']));
        $this->assertTrue($schema->hasIndex('cases', ['customer_id']));
        $this->assertFalse($schema->hasTable('deals'));
        $this->assertSame(0, DB::connection('legacy')->table('cases')->count());
    }

    private function createLegacySchema(): void
    {
        $connection = DB::connection('legacy');

        $connection->statement(<<<'SQL'
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                role TEXT NOT NULL DEFAULT 'user',
                active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                company TEXT NOT NULL DEFAULT '',
                email TEXT NOT NULL DEFAULT '',
                phone TEXT NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE contacts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER,
                name TEXT NOT NULL,
                job_title TEXT NOT NULL DEFAULT '',
                email TEXT NOT NULL DEFAULT '',
                phone TEXT NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE cases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER,
                assignee_id INTEGER,
                title TEXT NOT NULL,
                kind TEXT NOT NULL DEFAULT 'lead',
                status TEXT NOT NULL DEFAULT 'new',
                priority TEXT NOT NULL DEFAULT 'normal',
                due_date TEXT,
                amount REAL NOT NULL DEFAULT 0,
                description TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
                FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE case_contacts (
                case_id INTEGER NOT NULL,
                contact_id INTEGER NOT NULL,
                PRIMARY KEY (case_id, contact_id),
                FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
                FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE deals (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                amount REAL NOT NULL DEFAULT 0,
                stage TEXT NOT NULL DEFAULT 'new',
                expected_close_date TEXT,
                notes TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE plugins (
                slug TEXT PRIMARY KEY,
                enabled INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )
            SQL);

        $connection->statement(<<<'SQL'
            CREATE TABLE deal_activity (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event TEXT NOT NULL,
                entity_type TEXT NOT NULL,
                entity_id INTEGER NOT NULL,
                message TEXT NOT NULL,
                created_at TEXT NOT NULL
            )
            SQL);
    }

    private function insertLegacyRows(): void
    {
        $connection = DB::connection('legacy');

        $connection->table('users')->insert([
            'id' => 7,
            'name' => 'Legacy Admin',
            'email' => 'legacy@example.com',
            'role' => 'admin',
            'active' => 1,
            'created_at' => '2024-01-02 03:04:05',
            'updated_at' => '2024-01-02 03:04:05',
        ]);

        $connection->table('clients')->insert([
            'id' => 3,
            'name' => 'Acme Industries',
            'company' => 'Acme',
            'email' => 'hello@acme.test',
            'phone' => '',
            'notes' => '',
            'created_at' => '2024-01-01 00:00:00',
            'updated_at' => '2024-01-01 00:00:00',
        ]);

        $connection->table('contacts')->insert([
            'id' => 5,
            'client_id' => 3,
            'name' => 'Jane Doe',
            'job_title' => 'CTO',
            'email' => 'jane@acme.test',
            'phone' => '',
            'notes' => '',
            'created_at' => '2024-01-01 00:00:00',
            'updated_at' => '2024-01-01 00:00:00',
        ]);

        $connection->table('cases')->insert([
            'id' => 11,
            'client_id' => 3,
            'assignee_id' => 7,
            'title' => 'Old issue',
            'kind' => 'issue',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2024-02-01',
            'amount' => 12.5,
            'description' => 'keep me',
            'created_at' => '2024-01-05 06:07:08',
            'updated_at' => '2024-01-06 06:07:08',
        ]);

        $connection->table('case_contacts')->insert([
            'case_id' => 11,
            'contact_id' => 5,
        ]);

        $connection->table('deals')->insert([
            'id' => 2,
            'client_id' => 3,
            'title' => 'Won deal',
            'amount' => 999.5,
            'stage' => 'won',
            'expected_close_date' => '2024-03-01',
            'notes' => 'from deals',
            'created_at' => '2023-05-06 07:08:09',
            'updated_at' => '2023-05-07 07:08:09',
        ]);

        $connection->table('plugins')->insert([
            'slug' => 'deal-activity',
            'enabled' => 1,
            'updated_at' => '2024-01-01 00:00:00',
        ]);

        $connection->table('deal_activity')->insert([
            'event' => 'client.created',
            'entity_type' => 'client',
            'entity_id' => 3,
            'message' => 'Added client "Acme Industries"',
            'created_at' => '2024-01-01 00:00:00',
        ]);
    }
}
