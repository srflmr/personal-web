<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
    use HasFactory, SoftDeletes;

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
}
