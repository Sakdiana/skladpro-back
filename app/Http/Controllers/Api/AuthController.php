<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Вход по email и паролю. Возвращает токен Sanctum, фронтенд кладёт его в localStorage('token')
 * и отправляет в заголовке Authorization: Bearer <token>.
 */
class AuthController extends ApiController
{
    public function login(Request $request)
    {
        $this->required($request->all(), ['email' => 'Эл. почта', 'password' => 'Пароль']);
        $email = mb_strtolower(trim((string) $request->input('email')));
        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw new ApiException(422, 'Неверная почта или пароль', ['email' => 'Неверная почта или пароль']);
        }

        return ['token' => $user->createToken('spa')->plainTextToken, 'user' => $user];
    }

    public function logout(Request $request)
    {
        $request->user('sanctum')?->currentAccessToken()?->delete();

        return ['ok' => true];
    }
}
