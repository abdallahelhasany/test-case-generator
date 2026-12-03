<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ApiSchema;
use App\Models\User;

class ApiSchemaPolicy
{
    public function view(User $user, ApiSchema $schema): bool
    {
        return $schema->user_id === $user->id;
    }

    public function update(User $user, ApiSchema $schema): bool
    {
        return $this->view($user, $schema);
    }

    public function delete(User $user, ApiSchema $schema): bool
    {
        return $this->view($user, $schema);
    }

    public function export(User $user, ApiSchema $schema): bool
    {
        return $this->view($user, $schema);
    }
}
