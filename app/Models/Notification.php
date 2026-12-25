<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use ApiAttributes;

    protected $table = 'notifications';

    protected $fillable = ['title', 'text', 'date', 'read'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['date' => 'datetime', 'read' => 'boolean'];
    }
}
