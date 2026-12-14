<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function suspend(User $user, User $target): Response
    {
        if ($target->isAdmin()) {
            return Response::deny('管理者は利用停止にできません');
        }

        if ($target->isSuspended()) {
            return Response::deny('このユーザーはすでに利用停止中です');
        }

        return Response::allow();
    }

    public function unsuspend(User $user, User $target): Response
    {
        return $target->isSuspended()
            ? Response::allow()
            : Response::deny('このユーザーは利用停止されていません');
    }
}
