<?php

namespace Database\Seeders;

use App\AppRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RecChairSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $chair = User::query()->updateOrCreate(
            ['email' => 'rec@spup.edu.ph'],
            [
                'name' => 'REC Chair',
                'password' => Hash::make('12345678'),
            ],
        );

        if ($chair->email_verified_at === null) {
            $chair->forceFill([
                'email_verified_at' => now(),
            ])->save();
        }

        $chair->assignRole(AppRole::Chair);
    }
}
