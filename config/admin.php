<?php

// The single admin account, created by AdminSeeder from these .env values.
// There is no default password: seeding stops if ADMIN_PASSWORD is missing or too weak.

return [

    'name' => env('ADMIN_NAME'),

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

];
