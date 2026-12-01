<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdatePasswordRequest;

class AccountPasswordController extends Controller
{
    public function edit()
    {
        return view('account.password.edit');
    }

    public function update(UpdatePasswordRequest $request)
    {
        $user = $request->user();
        $user->password = $request->password();

        $user->save();

        // 引数にtrueを入れることで、古いセッションを破棄
        $request->session()->regenerate(true);

        return to_route('settings.index')
            ->with('success', 'パスワードの変更が完了しました');
    }
}
