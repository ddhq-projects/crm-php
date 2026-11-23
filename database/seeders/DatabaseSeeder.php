<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a local administrator for development and browser checks.
     *
     * Credentials: test@test.test / password. The guard keeps this weak
     * account out of production databases.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Skipping the local test administrator outside local/testing.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => 'test@test.test'],
            [
                'name' => 'Test Admin',
                'role' => UserRole::Admin,
                'active' => true,
                'password' => 'password',
            ],
        );

        $this->command?->info('Local administrator ready: test@test.test / password');

        $this->call(DemoDataSeeder::class);
    }
}
