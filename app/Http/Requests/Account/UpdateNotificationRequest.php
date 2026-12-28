<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'weekly_notification_enabled' => ['boolean'],
            'monthly_notification_enabled' => ['boolean'],
        ];
    }

    public function weeklyNotificationEnabled(): bool
    {
        return $this->boolean('weekly_notification_enabled');
    }

    public function monthlyNotificationEnabled(): bool
    {
        return $this->boolean('monthly_notification_enabled');
    }
}
