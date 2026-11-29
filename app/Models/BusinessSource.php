<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSource extends Model
{
    protected $fillable = ['uploaded_file_id', 'type', 'url', 'label', 'status', 'status_message', 'match_status', 'identity', 'match_details', 'content', 'fetched_at'];

    protected function casts(): array
    {
        return ['identity' => 'array', 'match_details' => 'array', 'fetched_at' => 'datetime'];
    }

    public function facts(): HasMany
    {
        return $this->hasMany(ExtractedFact::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(UploadedFileRecord::class, 'uploaded_file_id');
    }
}
