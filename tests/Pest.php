<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Every test runs inside the Laravel application, on a fresh in-memory SQLite
| database (phpunit.xml), so tests never touch the MySQL data.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
| Helpers shared by the test files.
*/

// is_admin is not mass assignable, so it is set with forceFill(), like AdminSeeder does.
function admin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();

    return $user;
}
