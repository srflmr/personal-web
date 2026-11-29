<?php

namespace Database\Factories;

use App\Models\Blog;
use App\Models\BlogComment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Comments start as pending (approved_at is null), like comments sent from the site.
 *
 * @extends Factory<BlogComment>
 */
class BlogCommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blog_id' => Blog::factory(),
            'author_name' => fake()->name(),
            'content' => fake()->sentences(random_int(1, 3), true),
            // A comment cannot be older than its article.
            'created_at' => fn (array $attributes) => fake()->dateTimeBetween(
                Blog::find($attributes['blog_id'])->published_at,
                'now'
            ),
            'approved_at' => null,
        ];
    }

    /**
     * Approved by the admin 1 to 48 hours after it was sent, but not in the future.
     */
    public function approved(): static
    {
        return $this->state([
            'approved_at' => fn (array $attributes) => Carbon::instance($attributes['created_at'])
                ->addHours(random_int(1, 48))
                ->min(now()),
        ]);
    }
}
