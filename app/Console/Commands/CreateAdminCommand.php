<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'crm:create-admin
        {--name= : Full name}
        {--email= : Email address}
        {--password= : Password (at least 8 characters)}';

    protected $description = 'Create the first CRM administrator or promote an existing user';

    public function handle(): int
    {
        $name = $this->stringOption('name', 'Name');
        $email = strtolower(trim($this->stringOption('email', 'Email address')));
        $password = $this->passwordOption();

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150'],
                'password' => ['required', 'string', 'min:8', 'max:255'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = new User;
            $user->email = $email;
        }

        $user->name = $name;
        $user->role = UserRole::Admin;
        $user->active = true;
        $user->password = $password;
        $user->save();

        $this->components->info(sprintf('Administrator %s is ready.', $email));

        return self::SUCCESS;
    }

    private function stringOption(string $option, string $label): string
    {
        $value = $this->option($option);

        if ($value !== null) {
            return trim((string) $value);
        }

        if (! $this->input->isInteractive()) {
            return '';
        }

        return trim((string) $this->ask($label));
    }

    private function passwordOption(): string
    {
        $value = $this->option('password');

        if ($value !== null) {
            return (string) $value;
        }

        if (! $this->input->isInteractive()) {
            return '';
        }

        return (string) $this->secret('Password (at least 8 characters)');
    }
}
