<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BusinessProject extends Model
{
    use HasFactory;

    // user_id, slug, status and publication columns are deliberately not mass assignable.
    protected $fillable = ['name', 'theme_style', 'palette'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'draft_updated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(UploadedFileRecord::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(ExtractedFact::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(FactConflict::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(WebsitePage::class);
    }

    public function sections(): HasManyThrough
    {
        return $this->hasManyThrough(WebsiteSection::class, WebsitePage::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WebsiteVersion::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(PublicationRecord::class);
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(WebsiteVersion::class, 'published_version_id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->isPublished() && $this->draft_updated_at && $this->draft_updated_at->gt($this->published_at);
    }

    public function touchDraft(): void
    {
        $this->forceFill(['draft_updated_at' => now()])->save();
    }
}
