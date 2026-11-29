<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsitePage extends Model
{
    protected $fillable = ['page_key', 'title', 'meta_description'];

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('position')->orderBy('id');
    }
}
