<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Models\Person;

class PersonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('people.view');
    }

    public function view(User $user, Person $person): bool
    {
        return $user->can('people.view')
            || ($person->user_id !== null && $person->user_id === $user->getKey());
    }

    public function create(User $user): bool
    {
        return $user->can('people.create');
    }

    public function update(User $user, Person $person): bool
    {
        if ($user->can('people.update')) {
            return true;
        }

        return $person->user_id === $user->getKey() && $person->verification_status !== 'verified';
    }

    public function verify(User $user, Person $person): bool
    {
        return $user->can('people.verify');
    }

    public function viewIdentity(User $user, Person $person): bool
    {
        return $user->can('people.nik.view') || $person->user_id === $user->getKey();
    }

    public function delete(User $user, Person $person): bool
    {
        return $user->can('people.update');
    }
}
