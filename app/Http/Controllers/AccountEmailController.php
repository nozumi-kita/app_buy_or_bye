<?php

namespace App\Http\Controllers;

use App\Enums\OtpPurpose;
use App\Http\Requests\Account\UpdateEmailRequest;
use App\Support\EmailOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountEmailController extends Controller
{
    public function edit(Request $request)
    {
        $user = Auth::user();

        return view('account.email.edit', [
            'user' => $user,
        ]);
    }

    public function update(UpdateEmailRequest $request)
    {
        EmailOtp::send(OtpPurpose::EmailChange, $request->email(), [
            'user_id' => $request->user()->id,
        ]);

        return to_route('account.email.verify');
    }
}
