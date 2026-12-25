<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class LinkProduct extends Model
{
    use ApiAttributes;

    protected $table = 'link_products';

    protected $fillable = ['client_id', 'kind', 'barcode', 'article', 'marketplace', 'linked'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'linked' => 'boolean'];
    }
}
