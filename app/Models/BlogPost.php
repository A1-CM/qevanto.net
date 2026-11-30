<?php

namespace App\Models;

use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPost extends Model
{
    /** @use HasFactory<BlogPostFactory> */
    use HasFactory;

    protected $fillable = ['author_id', 'title', 'slug', 'excerpt', 'body', 'category', 'tags', 'cover_image_url', 'status', 'meta_title', 'meta_description', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'tags' => 'array'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
