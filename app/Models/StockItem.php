<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    use ApiAttributes;

    protected $table = 'stock_items';

    protected $fillable = ['barcode', 'article', 'client_id', 'client', 'cell', 'status', 'box', 'resource', 'qty', 'date', 'nominal'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'qty' => 'integer', 'date' => 'datetime', 'nominal' => 'boolean'];
    }
}
