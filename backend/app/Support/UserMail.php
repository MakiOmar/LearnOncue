<?php

namespace App\Support;

use App\Mail\PlainTextMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class UserMail
{
    public static function queuePlainText(User $user, string $subject, string $message, string $type): bool
    {
        if (! in_array($type, ['email', 'both'], true) || ! $user->email) {
            return false;
        }

        Mail::to($user->email)->queue(new PlainTextMail($subject, $message));

        return true;
    }
}
