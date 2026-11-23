<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Filament\Resources\CrmCases\Pages\CreateCrmCase;
use App\Filament\Resources\CrmCases\Pages\EditCrmCase;
use App\Filament\Resources\CrmCases\Pages\ListCrmCases;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CaseResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_administrator_can_create_a_case_with_relations(): void
    {
        $customer = Customer::factory()->create();
        $assignee = User::factory()->create();
        $contact = Contact::factory()->create();

        Livewire::test(CreateCrmCase::class)
            ->fillForm([
                'title' => 'Printer outage',
                'kind' => 'issue',
                'status' => 'in_progress',
                'priority' => 'high',
                'customer_id' => $customer->id,
                'assignee_id' => $assignee->id,
                'contacts' => [$contact->id],
                'due_date' => '2026-12-01',
                'amount' => '150.50',
                'description' => 'The office printer is offline.',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $case = CrmCase::query()->firstOrFail();

        $this->assertSame('Printer outage', $case->title);
        $this->assertSame('issue', $case->kind->value);
        $this->assertSame('in_progress', $case->status->value);
        $this->assertSame('high', $case->priority->value);
        $this->assertSame($customer->id, $case->customer_id);
        $this->assertSame($assignee->id, $case->assignee_id);
        $this->assertSame('2026-12-01', $case->due_date->format('Y-m-d'));
        $this->assertEquals(150.50, (float) $case->amount);
        $this->assertDatabaseHas('case_contacts', [
            'case_id' => $case->id,
            'contact_id' => $contact->id,
        ]);
    }

    public function test_title_amount_and_assignee_are_validated(): void
    {
        $inactive = User::factory()->inactive()->create();

        Livewire::test(CreateCrmCase::class)
            ->fillForm([
                'title' => '',
                'amount' => '-1',
                'assignee_id' => $inactive->id,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'required',
                'amount' => 'min',
                'assignee_id',
            ]);

        $this->assertSame(0, CrmCase::query()->count());
    }

    public function test_unknown_contact_is_rejected(): void
    {
        Livewire::test(CreateCrmCase::class)
            ->fillForm([
                'title' => 'Bad link',
                'contacts' => [9999],
            ])
            ->call('create')
            ->assertHasFormErrors(['contacts']);

        $this->assertSame(0, CrmCase::query()->count());
    }

    public function test_edit_page_updates_a_case_and_its_contacts(): void
    {
        $case = CrmCase::factory()->create(['title' => 'Old title']);
        $first = Contact::factory()->create();
        $second = Contact::factory()->create();
        $case->contacts()->attach($first);

        Livewire::test(EditCrmCase::class, ['record' => $case->id])
            ->fillForm([
                'title' => 'New title',
                'contacts' => [$second->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $case->refresh();

        $this->assertSame('New title', $case->title);
        $this->assertSame([$second->id], $case->contacts()->pluck('contacts.id')->all());
    }

    public function test_status_can_be_changed_from_the_table(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);

        Livewire::test(ListCrmCases::class)
            ->call('updateTableColumnState', 'status', (string) $case->getKey(), CaseStatus::Resolved->value);

        $this->assertSame(CaseStatus::Resolved, $case->refresh()->status);
    }

    public function test_table_can_be_searched_and_filtered(): void
    {
        $lead = CrmCase::factory()->create(['title' => 'Interested in upgrade', 'kind' => 'lead']);
        $issue = CrmCase::factory()->create(['title' => 'Broken login', 'kind' => 'issue']);
        $closed = CrmCase::factory()->status(CaseStatus::Closed)->create(['title' => 'Archived item', 'kind' => 'task']);

        Livewire::test(ListCrmCases::class)
            ->searchTable('Broken')
            ->assertCanSeeTableRecords([$issue])
            ->assertCanNotSeeTableRecords([$lead, $closed])
            ->call('resetTableSearch')
            ->filterTable('kind', 'lead')
            ->assertCanSeeTableRecords([$lead])
            ->assertCanNotSeeTableRecords([$issue, $closed]);
    }

    public function test_case_can_be_deleted_from_the_edit_page(): void
    {
        $case = CrmCase::factory()->create();

        Livewire::test(EditCrmCase::class, ['record' => $case->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('cases', ['id' => $case->id]);
    }

    public function test_case_list_does_not_run_an_n_plus_one_query(): void
    {
        $customer = Customer::factory()->create();
        $assignee = User::factory()->create();

        CrmCase::factory()
            ->count(12)
            ->create([
                'customer_id' => $customer->id,
                'assignee_id' => $assignee->id,
            ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::test(ListCrmCases::class);

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(
            25,
            $queryCount,
            'The case list should eager load customer, assignee and contact counts.',
        );
    }
}
