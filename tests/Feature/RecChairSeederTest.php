<?php

use App\AppRole;
use App\Models\User;
use Database\Seeders\RecChairSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('rec chair seeder creates a chair account', function () {
    $this->seed(RecChairSeeder::class);

    $chair = User::query()
        ->where('email', 'rec@spup.edu.ph')
        ->firstOrFail();

    expect($chair->name)->toBe('REC Chair')
        ->and($chair->email_verified_at)->not->toBeNull()
        ->and(Hash::check('12345678', $chair->password))->toBeTrue()
        ->and($chair->hasRole(AppRole::Chair))->toBeTrue();
});

test('rec chair seeder is idempotent', function () {
    $this->seed(RecChairSeeder::class);
    $this->seed(RecChairSeeder::class);

    $chair = User::query()
        ->where('email', 'rec@spup.edu.ph')
        ->firstOrFail();

    expect(User::query()->where('email', 'rec@spup.edu.ph')->count())->toBe(1)
        ->and($chair->roles()->where('role', AppRole::Chair->value)->count())->toBe(1);
});
