<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CardTemplateSeeder::class);

        // Data contoh hanya untuk komputer development.
        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);
        }
    }
}
