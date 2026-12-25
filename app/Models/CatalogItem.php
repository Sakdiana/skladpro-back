<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class CatalogItem extends Model
{
    use ApiAttributes;

    protected $table = 'catalog_items';

    protected $fillable = ['barcode', 'name', 'color', 'size', 'article', 'brand'];

    protected $hidden = ['created_at', 'updated_at', 'id'];

    protected function casts(): array
    {
        return [];
    }
}
