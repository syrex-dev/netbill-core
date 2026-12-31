<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('whatsapp.send') || $user->can('whatsapp.send_invoice');
    }

    public function view(User $user, Message $message): bool
    {
        if ($user->can('whatsapp.send')) {
            return true;
        }

        if ($user->can('whatsapp.send_invoice')) {
            $areaId = $message->customer?->area_id;

            return $areaId !== null && $user->assignedAreas()->whereKey($areaId)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('whatsapp.send') || $user->can('whatsapp.send_invoice');
    }

    public function update(User $user, Message $message): bool
    {
        return false;
    }

    public function delete(User $user, Message $message): bool
    {
        return false;
    }
}
