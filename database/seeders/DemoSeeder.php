<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;
use Database\Factories\BlogCommentFactory;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Extra demo data, so search, sorting, pagination, and moderation have something to work on.
 */
class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Technology::doesntExist() || Category::doesntExist()) {
            throw new RuntimeException('DemoSeeder uses existing technologies and categories. Run ContentSeeder first.');
        }

        Portfolio::factory()->count(11)->withTechnologies()->create();
        Blog::factory()->count(20)->withSources()->create();

        // Every article, the real ones included, gets 0 to 8 comments; about 80% are approved.
        foreach (Blog::all() as $blog) {
            for ($i = random_int(0, 8); $i > 0; $i--) {
                BlogComment::factory()
                    ->for($blog)
                    ->when(fake()->boolean(80), fn (BlogCommentFactory $factory) => $factory->approved())
                    ->create();
            }
        }
    }
}
