<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use ApiAttributes;

    protected $table = 'warehouses';

    protected $fillable = ['name', 'address', 'comment'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return [];
    }
}
