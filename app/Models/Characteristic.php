<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Characteristic extends Model
{
    use ApiAttributes;

    protected $table = 'characteristics';

    protected $fillable = ['name'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return [];
    }
}
