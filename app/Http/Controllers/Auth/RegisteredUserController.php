<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Support\EmailOtp;
use App\Support\GuestSession;
use Illuminate\Support\Facades\Hash;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.register')
            ->with([
                'guestLoggedIn' => GuestSession::isActive(),
                'otp' => EmailOtp::current(OtpPurpose::Registration),
            ]);
    }

    public function store(RegisterRequest $request)
    {
        EmailOtp::send(OtpPurpose::Registration, $request->email(), [
            'name' => $request->name(),
            'password' => Hash::make($request->password()),
        ]);

        return to_route('register.verify');
    }
}
