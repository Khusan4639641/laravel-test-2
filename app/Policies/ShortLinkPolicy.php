<?php

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;

class ShortLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->id;
    }

    public function delete(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->id;
    }

    public function restore(User $user, ShortLink $shortLink): bool
    {
        return false;
    }

    public function forceDelete(User $user, ShortLink $shortLink): bool
    {
        return false;
    }
}
