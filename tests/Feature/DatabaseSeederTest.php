<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_administrator_is_seeded_with_known_credentials(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@test.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->active);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue(Auth::attempt(['email' => 'test@test.test', 'password' => 'password']));
    }

    public function test_seeding_again_does_not_duplicate_the_account(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::query()->where('email', 'test@test.test')->count());
    }
}
