<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\CrmCases\CrmCaseResource;
use App\Filament\Settings\Pages\Settings as SettingsPage;
use App\Models\CrmCase;
use App\Models\User;
use App\Support\CaseTerminology;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CaseTerminologyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        Filament::setCurrentPanel(Filament::getPanel('settings'));
    }

    public function test_defaults_are_used_until_an_administrator_changes_them(): void
    {
        $this->assertSame('Case', CaseTerminology::singular());
        $this->assertSame('Cases', CaseTerminology::plural());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function labelPairs(): array
    {
        return [
            'opportunities' => ['Opportunity', 'Opportunities', 'Opportunities', 'Opportunity'],
            'leads' => ['Lead', 'Leads', 'Leads', 'Lead'],
            'deals' => ['Deal', 'Deals', 'Deals', 'Deal'],
            'custom' => ['Matter', 'Matters', 'Matters', 'Matter'],
        ];
    }

    #[DataProvider('labelPairs')]
    public function test_administrator_changes_the_record_names(
        string $singular,
        string $plural,
        string $expectedNavigation,
        string $expectedModelLabel,
    ): void {
        Livewire::test(SettingsPage::class)
            ->fillForm([
                CaseTerminology::SINGULAR_KEY => ' '.$singular.' ',
                CaseTerminology::PLURAL_KEY => $plural,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('settings', [
            'key' => CaseTerminology::SINGULAR_KEY,
            'value' => $singular,
        ]);
        $this->assertSame($singular, CaseTerminology::singular());
        $this->assertSame($plural, CaseTerminology::plural());
        $this->assertSame($expectedNavigation, CrmCaseResource::getNavigationLabel());
        $this->assertSame($expectedModelLabel, CrmCaseResource::getModelLabel());
        $this->assertSame($expectedNavigation, CrmCaseResource::getPluralModelLabel());
    }

    public function test_record_names_are_required_and_limited_to_fifty_characters(): void
    {
        Livewire::test(SettingsPage::class)
            ->fillForm([
                CaseTerminology::SINGULAR_KEY => '',
                CaseTerminology::PLURAL_KEY => str_repeat('a', 51),
            ])
            ->call('save')
            ->assertHasFormErrors([
                CaseTerminology::SINGULAR_KEY => 'required',
                CaseTerminology::PLURAL_KEY => 'max',
            ]);

        $this->assertSame('Case', CaseTerminology::singular());
        $this->assertSame('Cases', CaseTerminology::plural());
    }

    public function test_renamed_records_are_shown_in_the_panel_and_the_routes_do_not_move(): void
    {
        $case = CrmCase::factory()->create(['title' => 'Renamed record']);

        Livewire::test(SettingsPage::class)
            ->fillForm([
                CaseTerminology::SINGULAR_KEY => 'Opportunity',
                CaseTerminology::PLURAL_KEY => 'Opportunities',
            ])
            ->call('save');

        $this->actingAs($this->admin)
            ->get('/cases')
            ->assertOk()
            ->assertSee('Opportunities')
            ->assertSee('Renamed record');

        $this->assertSame('cases', $case->getTable());
        $this->assertSame('/cases', parse_url(CrmCaseResource::getUrl('index'), PHP_URL_PATH));
        $this->assertDatabaseHas('cases', ['id' => $case->id, 'title' => 'Renamed record']);
    }

    public function test_regular_users_cannot_change_the_record_names(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/general')->assertForbidden();
    }
}
