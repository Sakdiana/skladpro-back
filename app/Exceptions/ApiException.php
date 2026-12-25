<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Ошибка API в формате, который ждёт фронтенд: { message, errors }.
 */
class ApiException extends Exception
{
    public function __construct(public int $status, string $message, public array $errors = [])
    {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Запись не найдена'): self
    {
        return new self(404, $message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'errors' => (object) $this->errors], $this->status);
    }
}
