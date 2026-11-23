<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Settings\Resources\Users\Pages\CreateUser;
use App\Filament\Settings\Resources\Users\Pages\EditUser;
use App\Filament\Settings\Resources\Users\Pages\ListUsers;
use App\Models\CrmCase;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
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

    public function test_user_can_be_created_with_a_hashed_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Sam Reed',
                'email' => 'SAM@Example.com',
                'role' => UserRole::User->value,
                'active' => true,
                'password' => 'secret-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $user = User::query()->where('email', 'sam@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertNotSame('secret-password', $user->password);
        $this->assertSame(UserRole::User, $user->role);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Sam Reed',
                'email' => 'taken@example.com',
                'role' => UserRole::User->value,
                'password' => 'secret-password',
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);
    }

    public function test_password_is_optional_when_editing(): void
    {
        $user = User::factory()->create(['password' => 'original-password']);
        $originalHash = $user->password;

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['name' => 'Updated Name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame($originalHash, $user->password);
    }

    public function test_filling_password_on_edit_replaces_the_hash(): void
    {
        $user = User::factory()->create(['password' => 'original-password']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['password' => 'replacement-password'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('replacement-password', $user->refresh()->password));
    }

    public function test_users_list_shows_assigned_case_count(): void
    {
        $user = User::factory()->create();
        CrmCase::factory()->count(3)->assignedTo($user)->create();

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$user])
            ->assertTableColumnStateSet('assigned_cases_count', 3, $user);
    }

    public function test_deleting_a_user_unassigns_their_cases(): void
    {
        $user = User::factory()->create();
        $case = CrmCase::factory()->assignedTo($user)->create();

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('cases', ['id' => $case->id, 'assignee_id' => null]);
    }

    public function test_password_never_appears_in_the_users_table(): void
    {
        Livewire::test(ListUsers::class)->assertDontSee('password');
    }
}
