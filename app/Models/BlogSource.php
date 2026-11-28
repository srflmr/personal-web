<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['blog_id', 'title', 'url', 'position'])]
class BlogSource extends Model
{
    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }
}
