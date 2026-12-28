<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Support\EmailOtp;
use App\Support\GuestSession;
use App\Support\ItemOwner;
use App\Support\MedalAwarder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterOtpController extends Controller
{
    public function create()
    {
        $otp = EmailOtp::current(OtpPurpose::Registration);

        if ($otp === null) {
            return $this->redirectToForm();
        }

        return view('auth.verify-otp', [
            'email' => $otp->email,
        ]);
    }

    public function store(VerifyOtpRequest $request)
    {
        $otp = EmailOtp::current(OtpPurpose::Registration);

        if ($otp === null) {
            return $this->redirectToForm();
        }

        $otp->verify($request->code());

        try {
            $user = DB::transaction(function () use ($otp) {
                $user = new User;
                $user->name = $otp->payload['name'];
                $user->email = $otp->email;
                $user->password = $otp->payload['password'];
                $user->email_verified_at = now();
                $user->save();
                $user->profile()->create();

                if (GuestSession::isActive()) {
                    ItemOwner::current()->transferItemsTo($user);
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('login')->withErrors([
                'email' => 'このメールアドレスはすでに登録されています。ログインしてください。',
            ]);
        }

        $awardedMedalNames = MedalAwarder::awardFor($user)->pluck('name')->all();

        Auth::login($user);
        GuestSession::end();

        return redirect()->intended(route('items.index'))->with([
            'success' => 'ユーザー登録が完了しました',
            'awardedMedalNames' => $awardedMedalNames,
        ]);
    }

    public function resend()
    {
        $otp = EmailOtp::current(OtpPurpose::Registration);

        if ($otp === null) {
            return $this->redirectToForm();
        }

        $otp->resend();

        return to_route('register.verify')->with([
            'success' => 'メールを再送信しました',
        ]);
    }

    private function redirectToForm(): RedirectResponse
    {
        return to_route('register')->withErrors([
            'email' => '登録手続きがされていないか、有効期限が切れています。もう一度入力してください。',
        ]);
    }
}
