<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 開発時のダミーデータ
        if (App::environment(['local', 'testing'])) {
            $this->call([UserSeeder::class]);
            $this->call([ItemSeeder::class]);
        }

        // 本番環境で必要なデータ
        $this->call([MedalSeeder::class]);
    }
}
