<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGenerationLog extends Model
{
    protected $fillable = ['user_id', 'business_project_id', 'operation', 'model', 'status', 'error_code', 'duration_ms', 'prompt_tokens', 'output_tokens'];
}
