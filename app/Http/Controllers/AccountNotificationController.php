<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdateNotificationRequest;
use Illuminate\Http\Request;

class AccountNotificationController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('account.notifications.edit', [
            'profile' => $user->profile,
        ]);
    }

    public function update(UpdateNotificationRequest $request)
    {
        $profile = $request->user()->profile;

        $profile->weekly_notification_enabled = $request->weeklyNotificationEnabled();
        $profile->monthly_notification_enabled = $request->monthlyNotificationEnabled();

        $profile->save();

        return to_route('settings.index')
            ->with('success', '通知設定の更新が完了しました');
    }
}
