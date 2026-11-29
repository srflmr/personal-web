<?php

use App\Models\User;

test('the admin is redirected to the admin pages after signing in', function () {
    $user = admin();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);
    $response->assertRedirect(route('manage.portfolios.index'));

    $this->assertAuthenticatedAs($user);
});

test('a wrong password and an unknown email get the same message', function () {
    $user = admin();

    $wrongPassword = $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    $unknownEmail = $this->from(route('login'))->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'password']);

    $wrongPassword->assertRedirect(route('login'))->assertSessionHasErrors(['credentials' => __('auth.failed')]);
    $unknownEmail->assertSessionHasErrors(['credentials' => __('auth.failed')]);
    $this->assertGuest();
});

test('sign-in attempts are limited to 5 per minute for one email', function () {
    $user = admin();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertStatus(429);
    $this->assertGuest();
});

test('the sign-in page has no "remember me" option', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('name="remember"', false);
});

test('signing out ends the session', function () {
    $this->actingAs(admin())->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('guests are sent to the sign-in page from the admin pages', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'manage.portfolios.index',
    'manage.portfolios.create',
    'manage.blogs.index',
    'manage.blogs.create',
    'manage.comments.index',
    'manage.technologies.index',
    'manage.categories.index',
]);

test('a signed-in user who is not an admin gets 403', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('manage.portfolios.index'))->assertForbidden();
    $this->actingAs($user)->post(route('manage.technologies.store'), ['name' => 'Go'])->assertForbidden();
    $this->assertDatabaseMissing('technologies', ['name' => 'Go']);
});

test('admin pages are not stored by the browser', function () {
    $this->actingAs(admin())->get(route('manage.portfolios.index'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});
