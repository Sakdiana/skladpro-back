<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use ApiAttributes;

    protected $table = 'products';

    protected $fillable = ['name', 'price', 'cost', 'height', 'width', 'length', 'quantity'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['price' => 'float', 'cost' => 'float', 'height' => 'float', 'width' => 'float', 'length' => 'float', 'quantity' => 'integer'];
    }
}
