<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class ClientMessage extends Model
{
    use ApiAttributes;

    protected $table = 'client_messages';

    protected $fillable = ['author', 'date', 'text'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['date' => 'datetime'];
    }
}
