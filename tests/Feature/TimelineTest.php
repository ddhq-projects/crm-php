<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Models\Board;
use App\Models\BoardCase;
use App\Models\CrmCase;
use App\Models\User;
use App\Plugins\PluginManager;
use App\Support\CaseTerminology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        app(PluginManager::class)->synchronize();
    }

    public function test_creating_and_changing_a_record_is_recorded_with_its_author(): void
    {
        $case = CrmCase::factory()->create(['title' => 'First title']);

        $created = DB::table('activity_log')
            ->where('subject_type', CrmCase::class)
            ->where('subject_id', $case->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame($this->admin->id, (int) $created->causer_id);
        $this->assertSame(CaseTerminology::lowerPlural(), $created->log_name);
        $this->assertStringContainsString('Case', (string) $created->description);

        $case->update(['title' => 'Second title']);

        $updated = DB::table('activity_log')
            ->where('subject_type', CrmCase::class)
            ->where('subject_id', $case->id)
            ->where('event', 'updated')
            ->get();

        $this->assertCount(1, $updated);
        $this->assertStringContainsString('Second title', (string) $updated->first()->attribute_changes);
    }

    public function test_an_empty_save_and_a_reorder_add_nothing(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);
        $board = Board::factory()->create();

        $first = BoardCase::factory()->inBoard($board)->forCase($case)
            ->create(['status' => CaseStatus::New, 'position' => '65535']);
        $second = BoardCase::factory()->inBoard($board)
            ->create(['status' => CaseStatus::New, 'position' => '131070']);

        $before = DB::table('activity_log')->count();

        $case->save();
        $first->update(['position' => '200000']);
        $second->update(['position' => '300000']);

        $this->assertSame($before, DB::table('activity_log')->count());
    }

    public function test_a_column_move_is_one_status_change_however_many_boards_hold_the_record(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);

        $sales = Board::factory()->create();
        $delivery = Board::factory()->create();

        $salesCard = BoardCase::factory()->inBoard($sales)->forCase($case)->create();
        BoardCase::factory()->inBoard($delivery)->forCase($case)->create();

        $before = DB::table('activity_log')
            ->where('subject_type', CrmCase::class)
            ->where('subject_id', $case->id)
            ->where('event', 'updated')
            ->count();

        $salesCard->update(['status' => CaseStatus::Resolved]);

        $after = DB::table('activity_log')
            ->where('subject_type', CrmCase::class)
            ->where('subject_id', $case->id)
            ->where('event', 'updated')
            ->count();

        $this->assertSame($before + 1, $after);
        $this->assertSame(CaseStatus::Resolved, $case->refresh()->status);
    }

    public function test_the_written_timeline_collects_changes_and_comments(): void
    {
        $case = CrmCase::factory()->create(['title' => 'Timeline record']);
        $case->update(['priority' => 'high']);

        $case->comments()->create([
            'body' => 'Left a note',
            'commenter_id' => $this->admin->getKey(),
            'commenter_type' => $this->admin->getMorphClass(),
        ]);

        $entries = $case->timeline()->get();

        $this->assertGreaterThanOrEqual(3, $entries->count());
        $this->assertSame('comment_created', $entries->firstWhere('event', 'comment_created')?->event);
        $this->assertSame('created', $entries->firstWhere('event', 'created')?->event);
        $this->assertSame('updated', $entries->firstWhere('event', 'updated')?->event);
    }

    public function test_the_record_page_shows_the_timeline_only_to_staff(): void
    {
        $case = CrmCase::factory()->create(['title' => 'Visible record']);

        $this->actingAs($this->admin)
            ->get(CrmCaseResource::getUrl('view', ['record' => $case]))
            ->assertOk()
            ->assertSee('Timeline')
            ->assertSee('Visible record');

        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->get(CrmCaseResource::getUrl('view', ['record' => $case]))
            ->assertForbidden();
    }

    public function test_deleting_a_record_leaves_the_timeline_and_the_legacy_journal_intact(): void
    {
        $case = CrmCase::factory()->create(['title' => 'Closing record']);

        $case->delete();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => CrmCase::class,
            'subject_id' => $case->id,
            'event' => 'deleted',
        ]);

        // The global journal keeps working on its own table.
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('deal_activity'));
        $this->assertDatabaseHas('deal_activity', [
            'event' => 'case.deleted',
            'entity_id' => $case->id,
        ]);
    }
}
