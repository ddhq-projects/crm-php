<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Settings\Pages\Settings as SettingsPage;
use App\Models\User;
use App\Support\Settings as SettingStore;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsPageTest extends TestCase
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

    public function test_administrator_can_open_settings(): void
    {
        $this->get('/settings/general')
            ->assertOk()
            ->assertSee('General')
            ->assertSee('System name')
            ->assertSee('Support email')
            ->assertSee('Default language');
    }

    public function test_regular_user_cannot_open_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/general')->assertForbidden();
    }

    public function test_settings_are_saved(): void
    {
        Livewire::test(SettingsPage::class)
            ->fillForm([
                'brand_name' => 'Acme CRM',
                'support_email' => 'help@acme.test',
                'default_locale' => 'ru',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('settings', ['key' => 'brand_name', 'value' => 'Acme CRM']);
        $this->assertDatabaseHas('settings', ['key' => 'support_email', 'value' => 'help@acme.test']);
        $this->assertDatabaseHas('settings', ['key' => 'default_locale', 'value' => 'ru']);

        $this->assertSame('Acme CRM', SettingStore::get('brand_name'));
        $this->assertSame('ru', SettingStore::get('default_locale'));
    }

    public function test_settings_form_validates_input(): void
    {
        Livewire::test(SettingsPage::class)
            ->fillForm([
                'brand_name' => '',
                'support_email' => 'not-an-email',
            ])
            ->call('save')
            ->assertHasFormErrors([
                'brand_name' => 'required',
                'support_email' => 'email',
            ]);
    }

    public function test_settings_are_prefilled_from_the_store(): void
    {
        SettingStore::set('brand_name', 'Stored CRM');
        SettingStore::set('support_email', 'stored@acme.test');
        SettingStore::set('default_locale', 'ru');

        Livewire::test(SettingsPage::class)
            ->assertSchemaStateSet([
                'brand_name' => 'Stored CRM',
                'support_email' => 'stored@acme.test',
                'default_locale' => 'ru',
            ]);
    }

    public function test_system_default_language_is_applied_without_a_user_preference(): void
    {
        SettingStore::set('default_locale', 'ru');

        $this->actingAs(User::factory()->create(['locale' => null]))
            ->get('/')
            ->assertOk();

        $this->assertSame('ru', app()->getLocale());
    }
}
