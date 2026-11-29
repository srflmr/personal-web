<?php

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\Category;

beforeEach(function () {
    Category::create(['name' => 'Detection Engineering', 'slug' => 'detection-engineering']);
    $this->article = Blog::factory()->create();
});

test('a new comment waits for approval before it is shown', function () {
    $this->post(route('blog.comments.store', $this->article->slug), [
        'author_name' => 'Rina',
        'content' => 'Clear explanation, thank you.',
    ])->assertRedirect(route('blog.show', $this->article->slug).'#comment-form');

    $comment = BlogComment::firstOrFail();
    expect($comment->approved_at)->toBeNull();
    $this->get(route('blog.show', $this->article->slug))->assertDontSee('Clear explanation, thank you.');
});

test('the form cannot approve its own comment', function () {
    $this->post(route('blog.comments.store', $this->article->slug), [
        'author_name' => 'Rina',
        'content' => 'Trying to skip review.',
        'approved_at' => now()->toDateTimeString(),
    ]);

    expect(BlogComment::firstOrFail()->approved_at)->toBeNull();
});

test('a filled honeypot field is rejected', function () {
    $this->post(route('blog.comments.store', $this->article->slug), [
        'author_name' => 'Bot',
        'content' => 'Buy now.',
        'website' => 'https://spam.example.com',
    ])->assertSessionHasErrors('website');

    $this->assertDatabaseCount('blog_comments', 0);
});

test('comment input is validated', function (array $input, string $field) {
    $this->post(route('blog.comments.store', $this->article->slug), $input)
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('blog_comments', 0);
})->with([
    'name too short' => [['author_name' => 'R', 'content' => 'Fine comment.'], 'author_name'],
    'comment too long' => [['author_name' => 'Rina', 'content' => str_repeat('a', 1001)], 'content'],
    'control character' => [['author_name' => 'Rina', 'content' => "Bad\x07comment"], 'content'],
]);

test('comments are limited to 3 per minute from one address', function () {
    for ($comment = 1; $comment <= 3; $comment++) {
        $this->post(route('blog.comments.store', $this->article->slug), ['author_name' => 'Rina', 'content' => "Comment number {$comment}."]);
    }

    $this->post(route('blog.comments.store', $this->article->slug), ['author_name' => 'Rina', 'content' => 'One too many.'])
        ->assertStatus(429);
    $this->assertDatabaseCount('blog_comments', 3);
});

test('an approved comment is shown as plain text', function () {
    $comment = BlogComment::factory()->for($this->article)->create([
        'author_name' => '<b>Rina</b>',
        'content' => '<script>alert(1)</script>',
    ]);

    $this->actingAs(admin())->patch(route('manage.comments.approve', $comment->id))
        ->assertRedirect(route('manage.comments.index'));

    expect($comment->refresh()->approved_at)->not->toBeNull();
    $this->get(route('blog.show', $this->article->slug))
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<b>Rina</b>', false);
});

test('only pending comments can be approved', function () {
    $comment = BlogComment::factory()->for($this->article)->approved()->create();

    $this->actingAs(admin())->patch(route('manage.comments.approve', $comment->id))->assertNotFound();
});
