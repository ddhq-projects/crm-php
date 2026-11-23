<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use App\Plugins\PluginManager;
use DealActivity\Filament\ActivityPage;
use DealActivity\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DealActivityPluginTest extends TestCase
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

    public function test_activity_table_is_created_and_records_entity_events(): void
    {
        $this->assertTrue(Schema::hasTable('deal_activity'));

        $customer = Customer::factory()->create(['name' => 'Acme Industries']);
        $contact = Contact::factory()->create(['name' => 'Jane Doe']);
        $user = User::factory()->create(['name' => 'Sam Reed']);
        $case = CrmCase::factory()->forCustomer($customer)->create(['title' => 'New lead', 'kind' => 'lead']);

        $messages = \DB::table('deal_activity')->orderBy('id')->pluck('message')->all();

        $this->assertContains('Added customer "Acme Industries"', $messages);
        $this->assertContains('Added contact "Jane Doe"', $messages);
        $this->assertContains('Added user "Sam Reed"', $messages);
        $this->assertContains('Created lead "New lead"', $messages);

        $this->get('/settings/activity')->assertOk()->assertSee('Added customer "Acme Industries"');
    }

    public function test_a_created_customer_is_logged_with_the_customer_entity_type(): void
    {
        Customer::factory()->create(['name' => 'Acme Industries']);

        $row = \DB::table('deal_activity')->where('event', 'customer.created')->first();

        $this->assertNotNull($row);
        $this->assertSame('customer', $row->entity_type);
        $this->assertSame('Added customer "Acme Industries"', $row->message);
    }

    public function test_status_changes_are_logged_once_and_other_updates_are_not(): void
    {
        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);

        $case->update(['status' => CaseStatus::Resolved]);
        $statusRows = \DB::table('deal_activity')->where('event', 'case.status_changed')->count();
        $this->assertSame(1, $statusRows);
        $this->assertStringContainsString('New → Resolved', (string) \DB::table('deal_activity')
            ->where('event', 'case.status_changed')->value('message'));

        $case->update(['title' => 'Renamed case']);
        $this->assertSame(1, \DB::table('deal_activity')->where('event', 'case.status_changed')->count());

        $case->delete();
        $this->assertSame(1, \DB::table('deal_activity')->where('event', 'case.deleted')->count());
    }

    public function test_widget_shows_only_the_five_latest_events(): void
    {
        foreach (range(1, 7) as $index) {
            Customer::factory()->create(['name' => 'Customer '.$index]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Recent activity')
            ->assertSee('Added customer "Customer 7"')
            ->assertDontSee('Added customer "Customer 1"');
    }

    public function test_disabling_keeps_log_data_and_hides_the_interface(): void
    {
        Customer::factory()->create(['name' => 'Kept Customer']);
        $this->get('/settings/activity')->assertOk();

        app(PluginManager::class)->disable('deal-activity');

        $this->assertFalse((bool) \DB::table('plugins')->where('slug', 'deal-activity')->value('enabled'));
        $this->assertSame(1, \DB::table('deal_activity')->count());

        $this->get('/settings/activity')->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('Recent activity');

        app(PluginManager::class)->enable('deal-activity');

        $this->get('/settings/activity')->assertOk()->assertSee('Kept Customer');
    }

    public function test_activity_page_shows_two_hundred_recent_rows(): void
    {
        $customer = Customer::factory()->create();

        \DB::table('deal_activity')->insert(
            collect(range(1, 205))->map(fn (int $index): array => [
                'event' => 'customer.updated',
                'entity_type' => 'customer',
                'entity_id' => $customer->id,
                'message' => 'Entry '.$index,
                'created_at' => now()->subMinutes(205 - $index),
            ])->all(),
        );

        Livewire::test(ActivityPage::class)
            ->assertCanSeeTableRecords(Activity::query()->latest('id')->limit(25)->get())
            ->assertCanNotSeeTableRecords([Activity::query()->orderBy('id')->first()]);
    }
}
