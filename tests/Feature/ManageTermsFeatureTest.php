<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;

test('the admin adds a technology', function () {
    $this->actingAs(admin())->post(route('manage.technologies.store'), ['name' => '  Go  '])
        ->assertRedirect(route('manage.technologies.index'));

    $this->assertDatabaseHas('technologies', ['name' => 'Go']);
});

test('a technology name must be unique', function () {
    Technology::create(['name' => 'Go']);

    $this->actingAs(admin())->post(route('manage.technologies.store'), ['name' => 'Go'])
        ->assertSessionHasErrors('name');
    $this->assertDatabaseCount('technologies', 1);
});

test('a technology used by a project cannot be deleted, even when the project is in the trash', function () {
    $technology = Technology::create(['name' => 'Redis']);
    $project = Portfolio::factory()->create();
    $project->technologies()->attach($technology);
    $project->delete();

    $this->actingAs(admin())->delete(route('manage.technologies.destroy', $technology->id))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('technologies', ['id' => $technology->id]);
});

test('an unused technology is deleted', function () {
    $technology = Technology::create(['name' => 'Redis']);

    $this->actingAs(admin())->delete(route('manage.technologies.destroy', $technology->id))
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('technologies', ['id' => $technology->id]);
});

test('a new category gets a slug that stays when it is renamed', function () {
    $admin = admin();
    $this->actingAs($admin)->post(route('manage.categories.store'), ['name' => 'Cloud & DevOps']);
    $category = Category::firstOrFail();
    expect($category->slug)->toBe('cloud-devops');

    $this->actingAs($admin)->put(route('manage.categories.update', $category->id), ['rename_name' => 'Cloud Security']);

    $category->refresh();
    expect($category->name)->toBe('Cloud Security')
        ->and($category->slug)->toBe('cloud-devops');
});

test('a category used by an article cannot be deleted', function () {
    $category = Category::create(['name' => 'Threat Hunting', 'slug' => 'threat-hunting']);
    Blog::factory()->create(['category_id' => $category->id]);

    $this->actingAs(admin())->delete(route('manage.categories.destroy', $category->id))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});
