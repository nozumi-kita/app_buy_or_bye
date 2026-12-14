<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUserRequest;
use App\Models\User;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(IndexUserRequest $request)
    {
        $keyword = $request->keyword();
        $role = $request->role();
        $status = $request->status();

        $users = User::query()
            ->when($keyword, function ($query, $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('name', "%{$keyword}%")
                        ->orWhereLike('email', "%{$keyword}%");
                });
            })
            ->when($status, function ($query, $status) {
                if ($status === 'active') {
                    $query->whereNull('suspended_at');
                } elseif ($status === 'suspended') {
                    $query->whereNotNull('suspended_at');
                }
            })
            ->when($role, function ($query, $role) {
                $query->where('role', '=', $role);
            })
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'keyword' => $keyword,
            'role' => $role,
            'status' => $status,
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
