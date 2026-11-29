<?php

namespace App\Contracts\Repositories;

use App\Models\User;

/**
 * @extends RepositoryInterface<User>
 */
interface UserRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?User;

    /**
     * Create the user, or reset name/password if the email already exists.
     */
    public function createOrUpdateAdmin(string $name, string $email, #[\SensitiveParameter] string $password): User;
}
