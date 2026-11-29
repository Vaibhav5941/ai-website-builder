<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    protected $fillable = ['city', 'category', 'description', 'phone', 'email', 'address', 'website_url', 'google_listing_url', 'social_links'];

    protected function casts(): array
    {
        return ['social_links' => 'array'];
    }
}
