<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

// approved_at is not fillable: only the moderation action may set it.
#[Fillable(['blog_id', 'author_name', 'content'])]
class BlogComment extends Model
{
    use HasFactory, Prunable, SoftDeletes;

    /**
     * Days a comment stays in the trash before it is deleted permanently.
     */
    public const TRASH_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }

    /**
     * Comments that have been in the trash for TRASH_DAYS days. Used by `php artisan model:prune`.
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::TRASH_DAYS));
    }

    /**
     * The day a comment in the trash is deleted permanently.
     */
    protected function prunesOn(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->deleted_at?->copy()->addDays(self::TRASH_DAYS),
        );
    }

    /**
     * Comments the admin has approved; only these are shown on the site.
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->whereNotNull('approved_at');
    }

    /**
     * Comments waiting for review.
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('approved_at');
    }

    /**
     * Comments whose name, text, or article title contains the search term.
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
            $query->where('author_name', 'like', $pattern)
                ->orWhere('content', 'like', $pattern)
                ->orWhereHas('blog', fn (Builder $query) => $query->where('title', 'like', $pattern));
        });
    }

    /**
     * Newest or oldest first by the time the comment was received; anything else is newest first.
     */
    #[Scope]
    protected function sorted(Builder $query, string $sort): void
    {
        $sort === 'oldest'
            ? $query->orderBy('created_at')->orderBy('id')
            : $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
