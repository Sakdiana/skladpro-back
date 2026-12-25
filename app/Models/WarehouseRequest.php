<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class WarehouseRequest extends Model
{
    use ApiAttributes;

    protected $table = 'warehouse_requests';

    protected $fillable = ['number', 'date', 'client_id', 'entity', 'type_id', 'stage', 'time', 'executor', 'status', 'extra'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['date' => 'datetime', 'client_id' => 'integer', 'type_id' => 'integer', 'extra' => 'array'];
    }

    public function type()
    {
        return $this->belongsTo(RequestType::class, 'type_id');
    }
}
