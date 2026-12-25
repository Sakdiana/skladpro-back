<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Минимальный клиент Telegram Bot API */
class Telegram
{
    private const API = 'https://api.telegram.org/bot';

    /** getMe: данные бота или null, если токен не подошёл / нет сети */
    public static function getMe(string $token): ?array
    {
        try {
            $res = Http::timeout(8)->get(self::API.$token.'/getMe');

            return $res->ok() && $res->json('ok') ? $res->json('result') : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function send(string $token, string|int $chatId, string $text): bool
    {
        try {
            return Http::timeout(8)->post(self::API.$token.'/sendMessage', ['chat_id' => $chatId, 'text' => $text])->ok();
        } catch (Throwable) {
            return false;
        }
    }
}
