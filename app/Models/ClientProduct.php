<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class ClientProduct extends Model
{
    use ApiAttributes;

    protected $table = 'client_products';

    protected $fillable = ['client_id', 'name', 'article', 'category', 'color', 'barcode', 'marketplace', 'size', 'qty', 'status', 'price', 'discount_price', 'fbs_price', 'fbs_cost', 'weight', 'width', 'length', 'height', 'characteristics', 'images', 'extra'];

    protected $hidden = ['created_at', 'updated_at', 'marketplace'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'qty' => 'integer', 'price' => 'float', 'discount_price' => 'float', 'fbs_price' => 'float', 'fbs_cost' => 'float', 'characteristics' => 'array', 'images' => 'array', 'extra' => 'array'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
