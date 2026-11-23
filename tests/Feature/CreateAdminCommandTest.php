<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_active_administrator(): void
    {
        $this->artisan('crm:create-admin', [
            '--name' => 'Alex Morgan',
            '--email' => 'alex@example.com',
            '--password' => 'secret-password',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'alex@example.com')->firstOrFail();

        $this->assertSame('Alex Morgan', $user->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->active);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_repeated_run_does_not_duplicate_the_email(): void
    {
        foreach (['first-password', 'second-password'] as $password) {
            $this->artisan('crm:create-admin', [
                '--name' => 'Alex Morgan',
                '--email' => 'alex@example.com',
                '--password' => $password,
            ])->assertSuccessful();
        }

        $this->assertSame(1, User::query()->where('email', 'alex@example.com')->count());
        $this->assertTrue(Hash::check('second-password', User::query()->firstOrFail()->password));
    }

    public function test_command_promotes_an_existing_user(): void
    {
        $user = User::factory()->client()->inactive()->create([
            'email' => 'client@example.com',
            'password' => 'old-password',
        ]);

        $this->artisan('crm:create-admin', [
            '--name' => 'Promoted User',
            '--email' => 'CLIENT@example.com',
            '--password' => 'new-password',
        ])->assertSuccessful();

        $user->refresh();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->active);
        $this->assertSame('Promoted User', $user->name);
        $this->assertTrue(Hash::check('new-password', $user->password));
    }

    public function test_command_rejects_invalid_input(): void
    {
        $this->artisan('crm:create-admin', [
            '--name' => '',
            '--email' => 'not-an-email',
            '--password' => 'short',
        ])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_command_never_prints_the_password(): void
    {
        $this->artisan('crm:create-admin', [
            '--name' => 'Alex Morgan',
            '--email' => 'alex@example.com',
            '--password' => 'super-secret-value',
        ])->doesntExpectOutputToContain('super-secret-value');
    }
}
