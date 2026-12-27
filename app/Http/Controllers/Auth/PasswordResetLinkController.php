<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    public function create(Request $request)
    {
        return view('auth.forgot-password');
    }

    public function store(SendPasswordResetLinkRequest $request)
    {
        Password::sendResetLink([
            'email' => $request->email(),
        ]);

        return to_route('password.request')
            ->with('success', 'パスワード再設定用のメールを送信しました');
    }
}
