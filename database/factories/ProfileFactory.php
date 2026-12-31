<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'weekly_notification_enabled' => false,
            'monthly_notification_enabled' => false,
        ];
    }

    public function weeklyNotificationOn(): static
    {
        return $this->state(fn (array $attributes) => [
            'weekly_notification_enabled' => true,
        ]);
    }

    public function monthlyNotificationOn(): static
    {
        return $this->state(fn (array $attributes) => [
            'monthly_notification_enabled' => true,
        ]);
    }
}
