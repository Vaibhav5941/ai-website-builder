<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteVersion extends Model
{
    protected $fillable = ['website_section_id', 'type', 'status', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
