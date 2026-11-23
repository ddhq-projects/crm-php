<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\CreateContact;
use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_contact_can_be_created_with_a_customer_and_cases(): void
    {
        $customer = Customer::factory()->create();
        $case = CrmCase::factory()->create();

        Livewire::test(CreateContact::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'name' => 'Jane Doe',
                'job_title' => 'CTO',
                'email' => 'jane@acme.test',
                'phone' => '+1 555 0101',
                'cases' => [$case->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $contact = Contact::query()->firstOrFail();

        $this->assertSame($customer->id, $contact->customer_id);
        $this->assertSame('Jane Doe', $contact->name);
        $this->assertSame([$case->id], $contact->cases()->pluck('cases.id')->all());
    }

    public function test_contact_form_rejects_bad_email_and_unknown_customer(): void
    {
        Livewire::test(CreateContact::class)
            ->fillForm([
                'name' => 'Jane Doe',
                'email' => 'not-an-email',
                'customer_id' => 9999,
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'email', 'customer_id']);

        $this->assertSame(0, Contact::query()->count());
    }

    public function test_contacts_can_be_searched_by_name_email_and_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'Acme Industries']);
        $matching = Contact::factory()->forCustomer($customer)->create(['name' => 'Jane Doe', 'email' => 'jane@acme.test']);
        $other = Contact::factory()->create(['name' => 'Bob Smith', 'email' => 'bob@globex.test']);

        Livewire::test(ListContacts::class)
            ->searchTable('jane')
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$other])
            ->call('resetTableSearch')
            ->searchTable('Acme')
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_deleting_a_contact_removes_case_links_only(): void
    {
        $case = CrmCase::factory()->create();
        $contact = Contact::factory()->create();
        $case->contacts()->attach($contact);

        Livewire::test(EditContact::class, ['record' => $contact->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('case_contacts', ['contact_id' => $contact->id]);
        $this->assertDatabaseHas('cases', ['id' => $case->id]);
    }
}
