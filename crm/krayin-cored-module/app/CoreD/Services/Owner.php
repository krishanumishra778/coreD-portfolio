<?php

namespace App\CoreD\Services;

use Webkul\User\Models\User;

/** The CRM user who owns website leads and their follow-up tasks (CORED_OWNER_USER_ID, else the first active user). */
class Owner
{
    public static function id(): ?int
    {
        $configured = config('cored.owner_user_id') ? (int) config('cored.owner_user_id') : null;
        try {
            if ($configured && User::query()->whereKey($configured)->where('status', 1)->exists()) {
                return $configured;
            }

            return User::query()->where('status', 1)->orderBy('id')->value('id') ?: User::query()->orderBy('id')->value('id');
        } catch (\Throwable $e) {
            return $configured;      // a lookup problem must never break saving an enquiry
        }
    }
}
