<?php

namespace App\Policies;

use App\Models\MessageTemplate;
use App\Models\User;

class MessageTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('whatsapp.templates');
    }

    public function view(User $user, MessageTemplate $template): bool
    {
        return $user->can('whatsapp.templates');
    }

    public function create(User $user): bool
    {
        return $user->can('whatsapp.templates');
    }

    public function update(User $user, MessageTemplate $template): bool
    {
        return $user->can('whatsapp.templates');
    }

    public function delete(User $user, MessageTemplate $template): bool
    {
        return false;
    }
}
