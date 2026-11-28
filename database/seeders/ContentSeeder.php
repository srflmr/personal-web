<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Portfolio;
use App\Models\Technology;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The real projects and articles, read from the PHP arrays in database/seeders/data.
 */
class ContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Portfolio::withTrashed()->exists() || Blog::withTrashed()->exists()) {
            throw new RuntimeException('ContentSeeder needs empty tables. Run: php artisan migrate:fresh --seed');
        }

        // The tables are empty, so any image left in these folders belongs to a deleted record.
        Storage::disk('public')->deleteDirectory('portfolios');
        Storage::disk('public')->deleteDirectory('blogs');

        $projects = include database_path('seeders/data/portfolios.php');
        $articles = include database_path('seeders/data/blogs.php');

        // name => id
        $technologies = collect($projects)
            ->pluck('technologies')
            ->flatten()
            ->unique()
            ->mapWithKeys(fn (string $name) => [$name => Technology::create(['name' => $name])->id]);

        foreach ($projects as $project) {
            $portfolio = Portfolio::create(Arr::except($project, ['technologies', 'image']));
            $portfolio->technologies()->attach($technologies->only($project['technologies'])->values());

            // Copy the image into public storage, where uploaded images will also live.
            $path = 'portfolios/'.$portfolio->id.'/'.$project['image'];
            Storage::disk('public')->put($path, file_get_contents(database_path('seeders/images/'.$project['image'])));
            $portfolio->update(['image' => $path]);
        }

        // name => id
        $categories = collect(['Detection Engineering', 'Security Engineering', 'Tutorial'])
            ->mapWithKeys(fn (string $name) => [
                $name => Category::create(['name' => $name, 'slug' => Str::slug($name)])->id,
            ]);

        // Articles have no image of their own; the pages show the category illustration.
        foreach ($articles as $article) {
            $blog = Blog::create([
                ...Arr::only($article, ['title', 'slug', 'excerpt', 'content', 'published_at']),
                'category_id' => $categories[$article['category']],
            ]);

            foreach ($article['sources'] as $position => $source) {
                $blog->sources()->create([...$source, 'position' => $position]);
            }
        }
    }
}
