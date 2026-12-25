<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class CrmOrder extends Model
{
    use ApiAttributes;

    protected $table = 'crm_orders';

    protected $fillable = ['customer', 'phone', 'receiver', 'status', 'products', 'amount', 'date', 'comment', 'extra'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'date' => 'datetime', 'extra' => 'array'];
    }
}
