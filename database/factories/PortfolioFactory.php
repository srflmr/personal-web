<?php

namespace Database\Factories;

use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Demo projects. Links use example.com, a domain reserved for examples,
 * so demo data never points to a real site.
 *
 * @extends Factory<Portfolio>
 */
class PortfolioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(3), '.');
        $slug = Str::slug($title);

        return [
            'title' => $title,
            'slug' => $slug,
            'description' => fake()->text(200),
            'body' => implode("\n\n", fake()->paragraphs(3)),
            'context' => fake()->randomElement(['Course project', 'Work tool', 'Personal project']),
            'repository_url' => 'https://example.com/repositories/'.$slug,
            'demo_url' => fake()->boolean(40) ? 'https://example.com/demos/'.$slug : null,
            'image' => null,
            'published_at' => fake()->dateTimeBetween('2024-01-01', '2025-12-31')->format('Y-m-d'),
        ];
    }

    /**
     * Attach 1 to 4 existing technologies to each project.
     */
    public function withTechnologies(): static
    {
        return $this->afterCreating(function (Portfolio $portfolio) {
            $portfolio->technologies()->attach(
                Technology::inRandomOrder()->take(random_int(1, 4))->pluck('id')
            );
        });
    }
}
