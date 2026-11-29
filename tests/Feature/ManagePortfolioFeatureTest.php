<?php

use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->technology = Technology::create(['name' => 'Laravel']);
});

// A valid form; each test changes only the fields it is about.
function projectForm(array $changes = []): array
{
    return array_merge([
        'title' => 'Alert Triage Dashboard',
        'description' => 'A dashboard that groups alerts by rule.',
        'body' => "First paragraph.\n\nSecond paragraph.",
        'context' => 'Work tool',
        'repository_url' => 'https://example.com/repo',
        'demo_url' => '',
        'published_at' => '2026-01-15',
        'technologies' => [Technology::value('id')],
    ], $changes);
}

test('the admin adds a project with an image saved as WebP', function () {
    $response = $this->actingAs(admin())->post(route('manage.portfolios.store'), projectForm([
        'slug' => 'chosen-by-the-form',
        'image' => UploadedFile::fake()->image('screen.jpg', 1200, 800),
    ]));
    $response->assertRedirect(route('manage.portfolios.index'));

    $project = Portfolio::firstOrFail();
    // The slug comes from the title, never from the form.
    expect($project->slug)->toBe('alert-triage-dashboard')
        ->and($project->image)->toStartWith("portfolios/{$project->id}/")
        ->and($project->image)->toEndWith('.webp')
        ->and($project->technologies->pluck('name')->all())->toBe(['Laravel']);
    Storage::disk('public')->assertExists($project->image);
});

test('project input is validated', function (array $changes, string $field) {
    $this->actingAs(admin())->post(route('manage.portfolios.store'), projectForm($changes))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('portfolios', 0);
})->with([
    'empty title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 151)], 'title'],
    'control character' => [['title' => "Bad\x07title"], 'title'],
    'javascript link' => [['repository_url' => 'javascript:alert(1)'], 'repository_url'],
    'link that is not http or https' => [['repository_url' => 'ftp://example.com/file'], 'repository_url'],
    // A closure, so "tomorrow" is worked out when the test runs, in the app's time zone (WIB).
    'date in the future' => [fn () => ['published_at' => now()->addDay()->toDateString()], 'published_at'],
    'no technology' => [['technologies' => []], 'technologies'],
    'unknown technology' => [['technologies' => [999]], 'technologies.0'],
    'text file named .jpg' => [['image' => UploadedFile::fake()->createWithContent('photo.jpg', 'not an image')], 'image'],
    'SVG image' => [['image' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml')], 'image'],
    'image over 5 MB' => [['image' => UploadedFile::fake()->image('big.jpg')->size(5121)], 'image'],
]);

test('extra spaces are removed from single-line fields', function () {
    $this->actingAs(admin())->post(route('manage.portfolios.store'), projectForm(['title' => "  Alert   Triage \t Dashboard "]));

    expect(Portfolio::value('title'))->toBe('Alert Triage Dashboard');
});

test('editing without a new image keeps the current image and the slug', function () {
    $admin = admin();
    $this->actingAs($admin)->post(route('manage.portfolios.store'), projectForm([
        'image' => UploadedFile::fake()->image('screen.png', 800, 600),
    ]));
    $project = Portfolio::firstOrFail();

    $this->actingAs($admin)->put(route('manage.portfolios.update', $project->id), projectForm(['title' => 'Renamed Dashboard']))
        ->assertRedirect(route('manage.portfolios.index'));

    $project->refresh();
    expect($project->title)->toBe('Renamed Dashboard')
        ->and($project->slug)->toBe('alert-triage-dashboard');
    Storage::disk('public')->assertExists($project->image);
});

test('a project goes to the trash, can be restored, and is deleted permanently with its image', function () {
    $admin = admin();
    $this->actingAs($admin)->post(route('manage.portfolios.store'), projectForm([
        'image' => UploadedFile::fake()->image('screen.png', 800, 600),
    ]));
    $project = Portfolio::firstOrFail();

    // Permanent delete only works on items already in the trash.
    $this->actingAs($admin)->delete(route('manage.portfolios.force-destroy', $project->id))->assertNotFound();

    $this->actingAs($admin)->delete(route('manage.portfolios.destroy', $project->id));
    $this->assertSoftDeleted($project);
    Storage::disk('public')->assertExists($project->image);

    $this->actingAs($admin)->patch(route('manage.portfolios.restore', $project->id));
    $this->assertNotSoftDeleted($project);

    $this->actingAs($admin)->delete(route('manage.portfolios.destroy', $project->id));
    $this->actingAs($admin)->delete(route('manage.portfolios.force-destroy', $project->id));
    $this->assertDatabaseMissing('portfolios', ['id' => $project->id]);
    Storage::disk('public')->assertMissing("portfolios/{$project->id}");
});
