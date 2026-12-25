<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    /** Текущий пользователь; без входа — первый пользователь (демо-режим, см. API_AUTH_REQUIRED) */
    private function current(Request $request): User
    {
        return $request->user('sanctum') ?? User::orderBy('id')->first() ?? throw ApiException::notFound('Пользователь не найден');
    }

    public function me(Request $request)
    {
        return $this->current($request);
    }

    public function update(Request $request)
    {
        $user = $this->current($request);
        $body = $request->all();
        $this->required($body, ['firstName' => 'Имя', 'lastName' => 'Фамилия', 'email' => 'Эл. почта', 'phone' => 'Номер телефона']);

        $password = $body['password'] ?? null;
        if ($password && $password !== ($body['passwordConfirm'] ?? null)) {
            throw new ApiException(422, 'Пароли не совпадают', ['passwordConfirm' => 'Пароли не совпадают']);
        }
        if (User::where('email', $body['email'])->whereKeyNot($user->id)->exists()) {
            throw new ApiException(422, 'Эта почта уже занята', ['email' => 'Эта почта уже занята']);
        }
        unset($body['password'], $body['passwordConfirm'], $body['name']);

        $user->fillFromApi($body);
        $user->name = trim("{$body['lastName']} {$body['firstName']}");
        if ($password) {
            $user->password = $password;
        }
        $user->save();

        return $user->fresh();
    }
}
