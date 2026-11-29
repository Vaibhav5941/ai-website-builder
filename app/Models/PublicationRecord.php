<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicationRecord extends Model
{
    protected $fillable = ['website_version_id', 'user_id', 'action', 'slug'];
}
