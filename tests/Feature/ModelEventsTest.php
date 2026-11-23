<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CaseStatus;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use App\Support\HookManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_listeners_run_by_priority_and_keep_registration_order(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $calls = [];

        $hooks->listen('customer.created', function () use (&$calls): void {
            $calls[] = 'default-second';
        }, 20);

        $hooks->listen('customer.created', function () use (&$calls): void {
            $calls[] = 'first';
        }, 10);

        $hooks->listen('customer.created', function () use (&$calls): void {
            $calls[] = 'default-first';
        }, 20);

        Customer::factory()->create();

        $this->assertSame(['first', 'default-second', 'default-first'], $calls);
    }

    public function test_entity_events_receive_the_model_and_original_values(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $payload = [];

        $hooks->listen('user.updated', function (User $user, array $original) use (&$payload): void {
            $payload = [$user->name, $original['name']];
        });

        $user = User::factory()->create(['name' => 'Old name']);
        $user->update(['name' => 'New name']);

        $this->assertSame(['New name', 'Old name'], $payload);
    }

    public function test_case_update_emits_one_update_and_one_status_event(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $events = [];

        $hooks->listen('case.updated', function () use (&$events): void {
            $events[] = 'updated';
        });

        $hooks->listen('case.status_changed', function (CrmCase $case, string $from, string $to) use (&$events): void {
            $events[] = 'status:'.$from.'>'.$to;
        });

        $case = CrmCase::factory()->create(['status' => CaseStatus::New]);

        $case->update(['title' => 'Renamed']);
        $this->assertSame(['updated'], $events);

        $case->update(['status' => CaseStatus::Resolved]);
        $this->assertSame(['updated', 'updated', 'status:new>resolved'], $events);
    }

    public function test_deleted_events_are_emitted(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $deleted = [];

        foreach (['customer.deleted', 'contact.deleted', 'user.deleted', 'case.deleted'] as $event) {
            $hooks->listen($event, function () use (&$deleted, $event): void {
                $deleted[] = $event;
            });
        }

        $customer = Customer::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();
        $case = CrmCase::factory()->create();

        $customer->delete();
        $contact->delete();
        $user->delete();
        $case->delete();

        $this->assertSame(['customer.deleted', 'contact.deleted', 'user.deleted', 'case.deleted'], $deleted);
    }
}
