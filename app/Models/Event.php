<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use ApiAttributes;

    protected $table = 'events';

    protected $fillable = ['date', 'time', 'type', 'title', 'subtitle', 'note'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }
}
