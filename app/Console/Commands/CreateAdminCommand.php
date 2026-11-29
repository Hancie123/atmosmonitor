<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\UserRepositoryInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminCommand extends Command
{
    protected $signature = 'atmos:admin
        {email? : Admin email address}
        {--name= : Display name}
        {--password= : Password (omit to be prompted; prefer ATMOS_ADMIN_PASSWORD in CI)}';

    protected $description = 'Create an admin account, or reset the password of an existing one';

    public function handle(UserRepositoryInterface $users): int
    {
        $email = $this->argument('email') ?? text('Email', required: true);
        $name = $this->option('name') ?? ($this->input->isInteractive() ? text('Name', default: 'Administrator') : 'Administrator');
        $password = $this->option('password')
            ?? env('ATMOS_ADMIN_PASSWORD')
            ?? password('Password (min. 12 characters)', required: true);

        $validator = Validator::make(
            compact('email', 'name', 'password'),
            [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:12'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $existed = $users->findByEmail($email) !== null;
        $users->createOrUpdateAdmin($name, $email, $password);

        $this->components->info($existed ? "Admin [{$email}] updated." : "Admin [{$email}] created.");
        $this->line('  Sign in at: '.route('admin.login'));

        return self::SUCCESS;
    }
}
