<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use ApiAttributes;

    protected $table = 'employees';

    protected $fillable = ['first_name', 'last_name', 'name', 'phone', 'email', 'password', 'role', 'department', 'active', 'extra'];

    protected $hidden = ['created_at', 'updated_at', 'password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'extra' => 'array'];
    }
}
