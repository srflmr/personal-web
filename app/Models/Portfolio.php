<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'slug',
    'description',
    'body',
    'context',
    'repository_url',
    'demo_url',
    'image',
    'published_at',
])]
class Portfolio extends Model
{
    use HasFactory, Prunable, SoftDeletes;

    /**
     * Days a project stays in the trash before it is deleted permanently.
     */
    public const TRASH_DAYS = 30;

    /**
     * A permanent delete (from the trash or by pruning) also deletes the image folder.
     * A soft delete keeps the files, so a restored project still has its image.
     */
    protected static function booted(): void
    {
        static::forceDeleted(function (Portfolio $portfolio) {
            Storage::disk('public')->deleteDirectory('portfolios/'.$portfolio->id);
        });
    }

    /**
     * Projects that have been in the trash for TRASH_DAYS days. Used by `php artisan model:prune`,
     * which deletes each one with forceDelete(), so the event above removes its files too.
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::TRASH_DAYS));
    }

    /**
     * A URL slug made from the title once, when the project is added (it never changes afterwards).
     * Only a-z, 0-9, and hyphens; at most 170 characters, including a "-2", "-3" suffix when the
     * slug is taken. Projects in the trash count as taken, so a restored project keeps its URL.
     */
    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'item';
        $slug = rtrim(substr($base, 0, 170), '-');

        for ($number = 2; static::withTrashed()->where('slug', $slug)->exists(); $number++) {
            $slug = rtrim(substr($base, 0, 170 - strlen("-{$number}")), '-')."-{$number}";
        }

        return $slug;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'date',
        ];
    }

    public function technologies(): BelongsToMany
    {
        // The pivot table name is given explicitly because it does not follow
        // Laravel's default name (portfolio_technology).
        return $this->belongsToMany(Technology::class, 'portfolio_technologies')->withTimestamps();
    }

    /**
     * The uploaded image, or a placeholder when the project has none.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->image
                ? asset('storage/'.$this->image)
                : asset('images/placeholders/portfolio.svg'),
        );
    }

    /**
     * The day a project in the trash is deleted permanently.
     */
    protected function prunesOn(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->deleted_at?->copy()->addDays(self::TRASH_DAYS),
        );
    }

    /**
     * Projects whose title, description, or technology contains the search term.
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        // % and _ are LIKE wildcards; escape them so they match only themselves.
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        // Grouped, so the OR conditions never bypass other conditions on the query.
        $query->where(function (Builder $query) use ($pattern) {
            $query->where('title', 'like', $pattern)
                ->orWhere('description', 'like', $pattern)
                ->orWhereHas('technologies', fn (Builder $query) => $query->where('name', 'like', $pattern));
        });
    }

    /**
     * Sort by one of the fixed options. Unknown values fall back to newest first,
     * and id is the tie-breaker so the order is stable across pages.
     */
    #[Scope]
    protected function sorted(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            'title_asc' => $query->orderBy('title')->orderBy('id'),
            'title_desc' => $query->orderByDesc('title')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }
}
