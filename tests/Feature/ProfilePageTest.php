<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Auth\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_authenticated_user_can_open_the_profile_page(): void
    {
        $this->get('/profile')
            ->assertOk()
            ->assertSee('Preferences')
            ->assertSee('Interface language');
    }

    public function test_profile_page_updates_name_and_preferences(): void
    {
        Livewire::test(Profile::class)
            ->fillForm([
                'name' => 'Updated Name',
                'locale' => 'ru',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->user->refresh();

        $this->assertSame('Updated Name', $this->user->name);
        $this->assertSame('ru', $this->user->locale);
    }

    public function test_profile_page_can_change_the_password(): void
    {
        Livewire::test(Profile::class)
            ->fillForm([
                'currentPassword' => 'password',
                'password' => 'new-secret-password',
                'passwordConfirmation' => 'new-secret-password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('new-secret-password', $this->user->refresh()->password));
    }

    public function test_profile_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(Profile::class)
            ->fillForm([
                'email' => 'taken@example.com',
            ])
            ->call('save')
            ->assertHasFormErrors(['email' => 'unique']);
    }

    public function test_language_preference_is_applied_to_the_panel(): void
    {
        $this->user->update(['locale' => 'ru']);

        $this->get('/')->assertOk();

        $this->assertSame('ru', app()->getLocale());
    }

    public function test_client_role_cannot_open_the_profile_page(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/profile')->assertForbidden();
    }
}
