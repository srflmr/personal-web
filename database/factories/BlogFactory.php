<?php

namespace Database\Factories;

use App\Models\Blog;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Demo articles. Source links use example.com, a domain reserved for examples.
 *
 * @extends Factory<Blog>
 */
class BlogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(5), '.');

        return [
            'category_id' => Category::inRandomOrder()->value('id'),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->text(200),
            'content' => implode("\n\n", [
                fake()->paragraph(4),
                '## '.rtrim(fake()->sentence(3), '.'),
                fake()->paragraph(5),
                '- '.implode("\n- ", fake()->sentences(3)),
                fake()->paragraph(4),
            ]),
            'image' => null,
            'published_at' => fake()->dateTimeBetween('2025-01-01', '2026-10-31')->format('Y-m-d'),
        ];
    }

    /**
     * Give each article 1 or 2 sources.
     */
    public function withSources(): static
    {
        return $this->afterCreating(function (Blog $blog) {
            $count = random_int(1, 2);

            for ($position = 0; $position < $count; $position++) {
                $blog->sources()->create([
                    'title' => rtrim(fake()->sentence(4), '.'),
                    'url' => 'https://example.com/sources/'.fake()->slug(3),
                    'position' => $position,
                ]);
            }
        });
    }
}
