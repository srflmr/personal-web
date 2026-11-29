<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'category_id',
    'title',
    'slug',
    'excerpt',
    'content',
    'image',
    'published_at',
])]
class Blog extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * A URL slug made from the title once, when the article is added (it never changes afterwards).
     * Same rules as Portfolio::uniqueSlug(): a-z, 0-9, and hyphens, at most 170 characters including
     * a "-2", "-3" suffix, and articles in the trash count as taken.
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BlogSource::class)->orderBy('position');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    /**
     * Turn article Markdown into HTML. Used by the article page and, later, the editor
     * preview, so both always use the same options:
     * - raw HTML is removed and unsafe links (javascript:, data:) are dropped;
     * - nesting and delimiter limits stop very large inputs from slowing the server
     *   (CommonMark has no limit by default).
     */
    public static function renderMarkdown(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'max_delimiters_per_line' => 1000,
        ]);
    }

    /**
     * The article content as HTML, rendered once per request.
     */
    protected function contentHtml(): Attribute
    {
        return Attribute::make(
            get: fn () => self::renderMarkdown($this->content),
        )->shouldCache();
    }

    /**
     * Estimated reading time at 200 words per minute, at least one minute.
     */
    protected function readingMinutes(): Attribute
    {
        return Attribute::make(
            get: fn () => max(1, (int) ceil(str_word_count(strip_tags($this->content_html)) / 200)),
        );
    }

    /**
     * The uploaded cover, else the category illustration, else a general placeholder.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->image) {
                    return asset('storage/'.$this->image);
                }

                $illustration = 'images/blog/'.$this->category?->slug.'.svg';

                return is_file(public_path($illustration))
                    ? asset($illustration)
                    : asset('images/placeholders/blog.svg');
            },
        );
    }

    /**
     * Articles whose title, excerpt, content, or category contains the search term.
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
                ->orWhere('excerpt', 'like', $pattern)
                ->orWhere('content', 'like', $pattern)
                ->orWhereHas('category', fn (Builder $query) => $query->where('name', 'like', $pattern));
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
