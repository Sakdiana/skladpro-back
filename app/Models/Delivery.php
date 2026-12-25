<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use ApiAttributes;

    protected $table = 'deliveries';

    protected $fillable = ['number', 'client_id', 'client', 'address', 'recipient', 'phone', 'courier', 'date', 'status', 'cost', 'extra'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'date' => 'date:Y-m-d', 'cost' => 'float', 'extra' => 'array'];
    }
}
