<?php

namespace App\Modules\Core\Policies;

use App\Models\User;
use App\Modules\Core\Models\Document;
use App\Modules\Core\Models\Person;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if ($user->can('people.document.view')) {
            return true;
        }

        $owner = $document->documentable;

        return $owner instanceof Person
            && $owner->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->can('people.create') || $user->can('people.update');
    }
}
