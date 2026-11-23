<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CasePriority;
use App\Enums\CaseStatus;
use App\Filament\Resources\Boards\Pages\CreateBoard;
use App\Filament\Resources\Boards\Pages\ViewBoard;
use App\Models\Board;
use App\Models\BoardCase;
use App\Models\CrmCase;
use App\Models\User;
use App\Support\HookManager;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_staff_creates_a_board(): void
    {
        Livewire::test(CreateBoard::class)
            ->fillForm(['name' => 'Sales pipeline', 'description' => 'Deals in play'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('boards', [
            'name' => 'Sales pipeline',
            'description' => 'Deals in play',
        ]);
    }

    public function test_a_case_is_placed_on_two_boards_and_only_once_per_board(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::InProgress]);
        $sales = Board::factory()->create();
        $delivery = Board::factory()->create();

        foreach ([$sales, $delivery] as $board) {
            Livewire::test(ViewBoard::class, ['record' => $board->getKey()])
                ->callAction('addCase', ['case_ids' => [$case->getKey()]])
                ->assertHasNoActionErrors();
        }

        $this->assertSame(2, $case->boardCards()->count());
        $this->assertSame(2, $case->boards()->count());
        $this->assertSame(CaseStatus::InProgress->value, $case->boardCards()->first()->status->value);

        $this->expectException(QueryException::class);

        BoardCase::query()->create([
            'board_id' => $sales->getKey(),
            'case_id' => $case->getKey(),
            'status' => CaseStatus::New->value,
            'position' => '65535',
        ]);
    }

    public function test_deleting_a_board_keeps_the_records(): void
    {
        $case = CrmCase::factory()->create();
        $board = Board::factory()->create();
        $card = BoardCase::factory()->inBoard($board)->forCase($case)->create();

        $board->delete();

        $this->assertDatabaseMissing('board_case', ['id' => $card->id]);
        $this->assertDatabaseHas('cases', ['id' => $case->id]);
    }

    public function test_moving_a_card_changes_one_board_order_and_the_shared_status(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);

        $rental = Board::factory()->create();
        $sales = Board::factory()->create();

        $moved = BoardCase::factory()->inBoard($rental)->forCase($case)
            ->create(['status' => CaseStatus::New, 'position' => '65535']);
        $neighbour = BoardCase::factory()->inBoard($rental)
            ->create(['status' => CaseStatus::New, 'position' => '131070']);
        $otherBoardCard = BoardCase::factory()->inBoard($sales)->forCase($case)
            ->create(['status' => CaseStatus::New, 'position' => '65535']);

        Livewire::test(ViewBoard::class, ['record' => $rental->getKey()])
            ->call('moveCard', (string) $moved->getKey(), CaseStatus::Resolved->value, null, null);

        $moved->refresh();
        $neighbour->refresh();
        $otherBoardCard->refresh();
        $case->refresh();

        $this->assertSame(CaseStatus::Resolved, $moved->status);
        $this->assertSame(CaseStatus::Resolved, $case->status);
        $this->assertSame(CaseStatus::Resolved, $otherBoardCard->status);

        // The neighbour keeps its column and its position; the other board keeps
        // its own order, only its column follows the shared status.
        $this->assertSame(CaseStatus::New, $neighbour->status);
        $this->assertSame(0, bccomp((string) $neighbour->position, '131070', 10));
        $this->assertSame(0, bccomp((string) $otherBoardCard->position, '65535', 10));
    }

    public function test_a_move_emits_one_status_event_and_a_reorder_emits_none(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $statusEvents = [];

        $hooks->listen('case.status_changed', function () use (&$statusEvents): void {
            $statusEvents[] = 'changed';
        });

        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);
        $board = Board::factory()->create();

        $first = BoardCase::factory()->inBoard($board)->forCase($case)
            ->create(['status' => CaseStatus::New, 'position' => '65535']);
        $second = BoardCase::factory()->inBoard($board)
            ->create(['status' => CaseStatus::New, 'position' => '131070']);

        $page = Livewire::test(ViewBoard::class, ['record' => $board->getKey()]);

        $page->call('moveCard', (string) $second->getKey(), CaseStatus::New->value, null, (string) $first->getKey());

        $this->assertCount(0, $statusEvents);

        $page->call('moveCard', (string) $first->getKey(), CaseStatus::Resolved->value, null, null);

        $this->assertCount(1, $statusEvents);
    }

    public function test_editing_the_record_status_updates_every_board(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);
        $sales = Board::factory()->create();
        $delivery = Board::factory()->create();

        $salesCard = BoardCase::factory()->inBoard($sales)->forCase($case)->create();
        $deliveryCard = BoardCase::factory()->inBoard($delivery)->forCase($case)->create();

        $case->update(['status' => CaseStatus::Waiting]);

        $this->assertSame(CaseStatus::Waiting, $salesCard->refresh()->status);
        $this->assertSame(CaseStatus::Waiting, $deliveryCard->refresh()->status);
    }

    public function test_the_board_searches_and_filters_cards(): void
    {
        $board = Board::factory()->create();

        $high = CrmCase::factory()->create(['title' => 'Urgent renewal', 'priority' => CasePriority::High]);
        $low = CrmCase::factory()->create(['title' => 'Quarterly review', 'priority' => CasePriority::Low]);

        BoardCase::factory()->inBoard($board)->forCase($high)->create();
        BoardCase::factory()->inBoard($board)->forCase($low)->create();

        $page = Livewire::test(ViewBoard::class, ['record' => $board->getKey()]);
        $page->set('tableSearch', 'Urgent')
            ->assertSee('Urgent renewal')
            ->assertDontSee('Quarterly review');

        $page->set('tableSearch', '')
            ->set('tableFilters.priority.value', CasePriority::Low->value)
            ->assertSee('Quarterly review')
            ->assertDontSee('Urgent renewal');
    }

    public function test_forbidden_users_cannot_open_a_board_or_move_a_card(): void
    {
        $client = User::factory()->client()->create();
        $inactive = User::factory()->inactive()->create();
        $board = Board::factory()->create();
        $card = BoardCase::factory()->inBoard($board)->create();

        $this->actingAs($client)->get('/boards/'.$board->getKey())->assertForbidden();
        $this->actingAs($inactive)->get('/boards/'.$board->getKey())->assertForbidden();

        $this->assertTrue(Gate::forUser($client)->denies('update', $card->case));
        $this->assertTrue(Gate::forUser($inactive)->denies('update', $card->case));
        $this->assertTrue(Gate::forUser($client)->denies('viewAny', Board::class));
    }
}
