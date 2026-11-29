<?php

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;

/**
 * @extends BaseRepository<User>
 */
class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->query()->where('email', strtolower($email))->first();
    }

    public function createOrUpdateAdmin(string $name, string $email, #[\SensitiveParameter] string $password): User
    {
        // The `hashed` cast on User hashes the password.
        return $this->query()->updateOrCreate(
            ['email' => strtolower($email)],
            ['name' => $name, 'password' => $password, 'email_verified_at' => now()],
        );
    }
}
