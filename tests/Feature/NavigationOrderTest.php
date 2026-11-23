<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Boards\BoardResource;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, class-string>
     */
    private function crmResources(): array
    {
        return [
            ContactResource::class,
            CrmCaseResource::class,
            BoardResource::class,
            CustomerResource::class,
        ];
    }

    public function test_the_crm_group_is_ordered_contacts_cases_boards_customers(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->create()] as $user) {
            $this->actingAs($user);
            Filament::setCurrentPanel(Filament::getPanel('admin'));

            $items = collect($this->crmResources())
                ->map(fn (string $resource): mixed => $resource::getNavigationItems()[0])
                ->sortBy(fn ($item): int => $item->getSort())
                ->map(fn ($item): string => (string) $item->getLabel())
                ->values()
                ->all();

            $this->assertSame(['Contacts', 'Cases', 'Boards', 'Customers'], $items);
        }
    }

    public function test_the_sort_values_are_fixed_constants(): void
    {
        $sorts = collect($this->crmResources())
            ->mapWithKeys(fn (string $resource): array => [
                $resource => (new \ReflectionProperty($resource, 'navigationSort'))->getValue(),
            ])
            ->all();

        $this->assertSame([
            ContactResource::class => 10,
            CrmCaseResource::class => 20,
            BoardResource::class => 30,
            CustomerResource::class => 40,
        ], $sorts);
    }
}
