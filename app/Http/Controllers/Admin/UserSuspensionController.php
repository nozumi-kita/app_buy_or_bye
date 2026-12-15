<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UserSuspensionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:suspend,user', only: ['store']),
            new Middleware('can:unsuspend,user', only: ['destroy']),
        ];
    }

    public function store(User $user)
    {
        $user->suspended_at = now();
        $user->save();

        return to_route('admin.users.show', $user)
            ->with('success', '利用を停止しました');
    }

    public function destroy(User $user)
    {
        $user->suspended_at = null;
        $user->save();

        return to_route('admin.users.show', $user)
            ->with('success', '利用停止を解除しました');
    }
}
