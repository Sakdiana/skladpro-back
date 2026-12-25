<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class RequestWarehouse extends Model
{
    use ApiAttributes;

    protected $table = 'request_warehouses';

    protected $fillable = ['name', 'marketplace', 'checked'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['checked' => 'boolean'];
    }
}
