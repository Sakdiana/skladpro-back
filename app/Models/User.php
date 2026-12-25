<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/** Пользователь системы (администратор склада). Отдаётся фронтенду как профиль /me */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use ApiAttributes, HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'first_name', 'last_name', 'middle_name', 'email', 'phone', 'role', 'avatar', 'password',
    ];

    protected $hidden = ['password', 'remember_token', 'email_verified_at', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
