<?php

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->category = Category::create(['name' => 'Detection Engineering', 'slug' => 'detection-engineering']);
});

function articleForm(array $changes = []): array
{
    return array_merge([
        'title' => 'Writing Detection Rules That Last',
        'excerpt' => 'How to keep detection rules useful after the first week.',
        'content' => "## Start small\n\nOne rule, one behaviour.",
        'category_id' => Category::value('id'),
        'published_at' => '2026-02-01',
        'sources' => [
            ['title' => 'Sigma specification', 'url' => 'https://example.com/sigma'],
            ['title' => '', 'url' => ''],
        ],
    ], $changes);
}

test('the admin publishes an article; empty source rows are ignored', function () {
    $this->actingAs(admin())->post(route('manage.blogs.store'), articleForm())
        ->assertRedirect(route('manage.blogs.index'));

    $article = Blog::firstOrFail();
    expect($article->slug)->toBe('writing-detection-rules-that-last')
        ->and($article->sources()->pluck('url')->all())->toBe(['https://example.com/sigma']);

    $this->get(route('blog.show', $article->slug))
        ->assertOk()
        ->assertSee('Writing Detection Rules That Last')
        ->assertSee('Sigma specification');
});

test('article input is validated', function (array $changes, string $field) {
    $this->actingAs(admin())->post(route('manage.blogs.store'), articleForm($changes))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('blogs', 0);
})->with([
    'empty content' => [['content' => ''], 'content'],
    'unknown category' => [['category_id' => 999], 'category_id'],
    'source without a title' => [['sources' => [['title' => '', 'url' => 'https://example.com']]], 'sources.0.title'],
    'source with a javascript link' => [['sources' => [['title' => 'Bad', 'url' => 'javascript:alert(1)']]], 'sources.0.url'],
    'more than five sources' => [['sources' => array_fill(0, 6, ['title' => 'A', 'url' => 'https://example.com'])], 'sources'],
]);

test('the editor preview uses the same safe Markdown renderer', function () {
    $response = $this->actingAs(admin())->postJson(route('manage.blogs.preview'), [
        'content' => "**bold**\n\n<script>alert(1)</script>",
    ]);

    $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    expect($response->json('html'))
        ->toContain('<strong>bold</strong>')
        ->not->toContain('<script>');
});

test('an article in the trash leaves the site and comes back when restored', function () {
    $admin = admin();
    $article = Blog::factory()->create();

    $this->actingAs($admin)->delete(route('manage.blogs.destroy', $article->id));
    $this->get(route('blog.show', $article->slug))->assertNotFound();

    $this->actingAs($admin)->patch(route('manage.blogs.restore', $article->id));
    $this->get(route('blog.show', $article->slug))->assertOk();
});
