<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id', 'desc')
            ->paginate(20);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function show(User $user)
    {
        $indexUrl = route('admin.users.index');
        $previousUrl = url()->previous();

        $backUrl = Str::before($previousUrl, '?') === $indexUrl
            ? $previousUrl
            : $indexUrl;

        return view('admin.users.show', [
            'user' => $user,
            'backUrl' => $backUrl,
        ]);
    }
}
