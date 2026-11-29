<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadedFileRecord extends Model
{
    protected $table = 'uploaded_files';

    protected $fillable = ['kind', 'original_name', 'disk_path', 'mime_type', 'size', 'status', 'status_message', 'use_on_site', 'alt_text'];

    protected $hidden = ['disk_path'];

    protected function casts(): array
    {
        return ['use_on_site' => 'boolean'];
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
