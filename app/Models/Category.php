<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use ApiAttributes;

    protected $table = 'categories';

    protected $fillable = ['name'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return [];
    }
}
