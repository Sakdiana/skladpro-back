<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use ApiAttributes;

    protected $table = 'documents';

    protected $fillable = ['client_id', 'type', 'number', 'date', 'amount', 'status', 'extra'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['client_id' => 'integer', 'date' => 'date:Y-m-d', 'amount' => 'float', 'extra' => 'array'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
