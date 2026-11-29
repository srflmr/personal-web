<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug'])]
class Category extends Model
{
    /**
     * A URL slug made from the name once, when the category is added (renaming keeps it, so the
     * illustration file and any links keep working). a-z, 0-9, and hyphens; at most 60 characters,
     * the column length, including a "-2", "-3" suffix when the slug is taken.
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = rtrim(substr($base, 0, 60), '-');

        for ($number = 2; static::where('slug', $slug)->exists(); $number++) {
            $slug = rtrim(substr($base, 0, 60 - strlen("-{$number}")), '-')."-{$number}";
        }

        return $slug;
    }

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class);
    }
}
