<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use ApiAttributes;

    protected $table = 'services';

    protected $fillable = ['name', 'price', 'cost'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['price' => 'float', 'cost' => 'float'];
    }
}
