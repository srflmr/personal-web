<?php

use App\Models\User;

it('does not let is_admin be mass assigned', function () {
    $user = new User(['name' => 'A', 'email' => 'a@example.com', 'is_admin' => true]);

    expect($user->is_admin)->toBeNull();
});
