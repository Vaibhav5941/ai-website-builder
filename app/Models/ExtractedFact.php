<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedFact extends Model
{
    protected $fillable = ['business_source_id', 'fact_key', 'item_label', 'value', 'group_key', 'source_type', 'source_ref', 'confidence', 'status', 'evidence', 'extracted_at'];

    protected function casts(): array
    {
        return ['extracted_at' => 'datetime'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }

    /** Facts from sources the owner has not rejected and that are confirmed to be this business. */
    public function scopeFromTrustedSource(Builder $query): void
    {
        $query->whereHas('source', fn (Builder $q) => $q->where('match_status', 'matched'));
    }
}
