<?php

namespace App\Models;

use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    protected $fillable = ['name', 'role', 'company', 'quote', 'photo_url', 'approved', 'published', 'position'];

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'published' => 'boolean'];
    }
}
