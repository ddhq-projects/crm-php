<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\CasesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ContactsRelationManager;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_customer_can_be_created_and_validated(): void
    {
        Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Acme Industries',
                'company' => 'Acme',
                'email' => 'hello@acme.test',
                'phone' => '+1 555 0100',
                'notes' => 'Key account',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('customers', [
            'name' => 'Acme Industries',
            'email' => 'hello@acme.test',
        ]);

        Livewire::test(CreateCustomer::class)
            ->fillForm(['name' => null, 'email' => 'not-an-email'])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'email']);
    }

    public function test_customers_can_be_searched_by_name_company_and_email(): void
    {
        $matching = Customer::factory()->create(['name' => 'Acme Industries', 'company' => 'Acme', 'email' => 'hello@acme.test']);
        $other = Customer::factory()->create(['name' => 'Globex', 'company' => 'Globex', 'email' => 'hello@globex.test']);

        Livewire::test(ListCustomers::class)
            ->searchTable('acme')
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$other])
            ->call('resetTableSearch')
            ->searchTable('globex.test')
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$matching]);
    }

    public function test_customer_list_shows_case_count_and_open_value(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();

        CrmCase::factory()->forCustomer($customer)->create(['amount' => 100, 'status' => CaseStatus::New]);
        CrmCase::factory()->forCustomer($customer)->create(['amount' => 50, 'status' => CaseStatus::Waiting]);
        CrmCase::factory()->forCustomer($customer)->create(['amount' => 999, 'status' => CaseStatus::Closed]);

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords([$customer, $other])
            ->assertTableColumnStateSet('cases_count', 3, $customer)
            ->assertTableColumnStateSet('open_amount', '150.00', $customer)
            ->assertTableColumnStateSet('cases_count', 0, $other);
    }

    public function test_customer_pages_live_on_the_customers_slug(): void
    {
        $customer = Customer::factory()->create();

        $this->get('/customers')->assertOk();
        $this->get('/customers/create')->assertOk();
        $this->get('/customers/'.$customer->id)->assertOk();
        $this->get('/customers/'.$customer->id.'/edit')->assertOk();

        $this->assertSame(
            '/customers',
            parse_url(route('filament.admin.resources.customers.index'), PHP_URL_PATH),
        );
    }

    public function test_client_page_lists_its_cases_and_contacts(): void
    {
        $customer = Customer::factory()->create();
        $case = CrmCase::factory()->forCustomer($customer)->create(['title' => 'Customer case']);
        $contact = Contact::factory()->forCustomer($customer)->create(['name' => 'Jane Doe']);

        $this->actingAs($this->admin)
            ->get('/customers/'.$customer->id)
            ->assertOk();

        Livewire::test(CasesRelationManager::class, [
            'ownerRecord' => $customer,
            'pageClass' => ViewCustomer::class,
        ])->assertCanSeeTableRecords([$case]);

        Livewire::test(ContactsRelationManager::class, [
            'ownerRecord' => $customer,
            'pageClass' => ViewCustomer::class,
        ])->assertCanSeeTableRecords([$contact]);

        $this->assertSame($customer->id, $case->customer_id);
        $this->assertSame($customer->id, $contact->customer_id);
    }

    public function test_deleting_a_customer_keeps_cases_and_contacts(): void
    {
        $customer = Customer::factory()->create();
        $case = CrmCase::factory()->forCustomer($customer)->create();
        $contact = Contact::factory()->forCustomer($customer)->create();

        Livewire::test(EditCustomer::class, ['record' => $customer->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('cases', ['id' => $case->id, 'customer_id' => null]);
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'customer_id' => null]);
    }
}
