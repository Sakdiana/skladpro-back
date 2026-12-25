<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    use ApiAttributes;

    protected $table = 'request_types';

    protected $fillable = ['name', 'settings', 'fields', 'stages'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'fields' => 'array', 'stages' => 'array'];
    }
}
