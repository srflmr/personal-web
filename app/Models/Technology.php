<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Technology extends Model
{
    public function portfolios(): BelongsToMany
    {
        // The pivot table name is given explicitly because it does not follow
        // Laravel's default name (portfolio_technology).
        return $this->belongsToMany(Portfolio::class, 'portfolio_technologies')->withTimestamps();
    }
}
