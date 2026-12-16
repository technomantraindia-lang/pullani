<?php

namespace Database\Seeders;

use App\Models\CrmTaxSetting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pullaniholidays.com'],
            [
                'name' => 'Pullani Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if (! CrmTaxSetting::exists()) {
            CrmTaxSetting::create([
                'gst_enabled' => false,
                'seller_gstin' => null,
                'seller_state' => 'Maharashtra',
                'seller_state_code' => '27',
            ]);
        }
    }
}
