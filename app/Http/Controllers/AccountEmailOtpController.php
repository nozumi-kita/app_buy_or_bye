<?php

namespace App\Http\Controllers;

use App\Enums\OtpPurpose;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Notifications\EmailChangeNotification;
use App\Support\EmailOtp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AccountEmailOtpController extends Controller
{
    public function create(Request $request)
    {
        $otp = $this->otpFor($request->user());

        if ($otp === null) {
            return $this->redirectToForm();
        }

        return view('account.email.verify', [
            'email' => $otp->email,
        ]);
    }

    public function store(VerifyOtpRequest $request)
    {
        $user = $request->user();
        $otp = $this->otpFor($user);

        if ($otp === null) {
            return $this->redirectToForm();
        }

        $otp->verify($request->code());

        $oldEmail = $user->email;

        try {
            DB::transaction(function () use ($user, $otp) {
                $user->email = $otp->email;
                $user->email_verified_at = now();
                $user->save();
            });
        } catch (UniqueConstraintViolationException) {
            return to_route('account.email')->withErrors([
                'email' => 'このメールアドレスはすでに使用されています。別のメールアドレスを入力してください。',
            ]);
        }

        Notification::route('mail', $oldEmail)->notify(new EmailChangeNotification);

        return to_route('settings.index')
            ->with('success', 'メールアドレスの変更が完了しました');
    }

    public function resend(Request $request)
    {
        $otp = $this->otpFor($request->user());

        if ($otp === null) {
            return $this->redirectToForm();
        }

        $otp->resend();

        return to_route('account.email.verify')
            ->with('success', 'メールを再送信しました');
    }

    private function otpFor(User $user): ?EmailOtp
    {
        $otp = EmailOtp::current(OtpPurpose::EmailChange);

        return $otp?->payload['user_id'] === $user->id
            ? $otp
            : null;
    }

    private function redirectToForm(): RedirectResponse
    {
        return to_route('account.email')->withErrors([
            'email' => '変更手続きが行われていないか、有効期限が切れています。もう一度入力してください。',
        ]);
    }
}
