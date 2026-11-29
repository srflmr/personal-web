<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;

beforeEach(function () {
    Category::create(['name' => 'Detection Engineering', 'slug' => 'detection-engineering']);
});

test('the public pages load', function (string $route) {
    Portfolio::factory()->count(2)->create();
    Blog::factory()->count(2)->create();

    $this->get(route($route))->assertOk();
})->with(['home', 'about', 'contact', 'portfolio.index', 'blog.index']);

test('a project page shows the project and its technologies', function () {
    $project = Portfolio::factory()->create(['title' => 'Detection Rule Tester']);
    $project->technologies()->attach(Technology::create(['name' => 'Python']));

    $this->get(route('portfolio.show', $project->slug))
        ->assertOk()
        ->assertSee('Detection Rule Tester')
        ->assertSee('Python');
});

test('array values in the search and sort fields do not break the lists', function () {
    $this->get('/portfolio?search[]=x&sort[]=x')->assertOk();
    $this->get('/blog?search[]=x&sort[]=x')->assertOk();
    $this->actingAs(admin())->get('/manage/portfolios?search[]=x&status[]=trash&sort[]=x')->assertOk();
});

test('unknown slugs and items in the trash return 404', function () {
    $project = Portfolio::factory()->create();
    $article = Blog::factory()->create();
    $project->delete();
    $article->delete();

    $this->get(route('portfolio.show', 'no-such-project'))->assertNotFound();
    $this->get(route('portfolio.show', $project->slug))->assertNotFound();
    $this->get(route('blog.show', $article->slug))->assertNotFound();
});

test('article Markdown cannot add scripts or javascript links', function () {
    $article = Blog::factory()->create([
        'content' => "Intro\n\n<script>alert(1)</script>\n\n[click](javascript:alert(2))",
    ]);

    $this->get(route('blog.show', $article->slug))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert(2)', false);
});

test('every response has the security headers', function () {
    $response = $this->get(route('home'));

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("script-src 'self' https://cdn.jsdelivr.net")
        ->not->toContain('unsafe-inline');
});
