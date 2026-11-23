<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Enums\CaseType;
use App\Enums\UserRole;
use App\Models\Board;
use App\Models\BoardCase;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_set_fills_every_table_within_the_expected_range(): void
    {
        $this->seed();

        $this->assertSame(24, User::query()->count());
        $this->assertSame(4, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame(18, User::query()->where('role', UserRole::User)->count());
        $this->assertSame(2, User::query()->where('role', UserRole::Client)->where('active', false)->count());

        $this->assertSame(30, Customer::query()->count());
        $this->assertSame(36, Contact::query()->count());
        $this->assertSame(30, Contact::query()->whereNotNull('customer_id')->count());
        $this->assertSame(6, Contact::query()->whereNull('customer_id')->count());

        $this->assertSame(32, CrmCase::query()->count());
        $this->assertSame(30, DB::table('case_contacts')->count());

        $this->assertSame(4, Board::query()->count());
        $this->assertSame(36, BoardCase::query()->count());

        $this->assertSame(32, DB::table('comments')->count());
        $this->assertSame(8, DB::table('comments')->whereNotNull('parent_id')->count());
        $this->assertSame(20, DB::table('comment_mentions')->count());
        $this->assertSame(20, DB::table('comment_reactions')->count());
    }

    public function test_every_case_status_type_and_priority_is_represented(): void
    {
        $this->seed();

        foreach (CaseStatus::cases() as $status) {
            $this->assertTrue(
                CrmCase::query()->where('status', $status->value)->exists(),
                'Missing status '.$status->value,
            );
        }

        foreach (CaseType::cases() as $type) {
            $this->assertTrue(
                CrmCase::query()->where('kind', $type->value)->exists(),
                'Missing type '.$type->value,
            );
        }

        foreach (CasePriority::cases() as $priority) {
            $this->assertTrue(
                CrmCase::query()->where('priority', $priority->value)->exists(),
                'Missing priority '.$priority->value,
            );
        }
    }

    public function test_boards_hold_every_case_with_valid_positions_and_matching_statuses(): void
    {
        $this->seed();

        $placed = BoardCase::query()->distinct()->pluck('case_id')->sort()->values()->all();
        $this->assertSame(CrmCase::query()->pluck('id')->sort()->values()->all(), $placed);

        $cards = BoardCase::query()->with('case')->get();

        foreach ($cards as $card) {
            $this->assertSame($card->case->status, $card->status);
        }

        $duplicates = BoardCase::query()
            ->get()
            ->groupBy(fn (BoardCase $card): string => $card->board_id.':'.$card->status->value.':'.$card->position)
            ->filter(fn ($group): bool => $group->count() > 1);

        $this->assertCount(0, $duplicates);
    }

    public function test_mentions_never_point_at_client_role_inactive_or_passwordless_users(): void
    {
        $this->seed();

        $mentionable = User::query()->mentionable()->pluck('id')->all();
        $mentioned = DB::table('comment_mentions')->pluck('commenter_id')->unique()->values()->all();

        $this->assertNotEmpty($mentioned);

        foreach ($mentioned as $id) {
            $this->assertContains($id, $mentionable);
        }
    }

    public function test_seeding_again_does_not_duplicate_demo_rows(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(24, User::query()->count());
        $this->assertSame(30, Customer::query()->count());
        $this->assertSame(32, CrmCase::query()->count());
        $this->assertSame(4, Board::query()->count());
        $this->assertSame(32, DB::table('comments')->count());
    }

    public function test_the_seeder_does_nothing_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, CrmCase::query()->count());
    }
}
