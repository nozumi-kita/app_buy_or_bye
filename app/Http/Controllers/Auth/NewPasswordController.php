<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return response()->view('auth.reset-password', [
            'email' => $request->query('email'),
            'token' => $token,
        ])->header('Referrer-Policy', 'no-referrer');
    }

    public function store(ResetPasswordRequest $request)
    {
        $status = Password::reset($request->credentials(), function (User $user, string $password) {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->setRememberToken(Str::random(60));

            $user->save();

            event(new PasswordReset($user));
        });

        return $status === Password::PasswordReset
            ? to_route('login')->with('success', 'パスワードの変更が完了しました')
            : to_route('password.request')->withErrors([
                'email' => 'リンクが無効か、有効期限が切れています。もう一度メールアドレスを入力してください。',
            ]);
    }
}
