<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactConflict extends Model
{
    protected $fillable = ['group_key', 'fact_key', 'item_label', 'status', 'resolved_fact_id', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }
}
