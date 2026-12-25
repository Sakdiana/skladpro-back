<?php

namespace App\Providers;

use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // SQLite не умеет lower() для кириллицы — регистрируем ulower() на PHP для поиска без учёта регистра
        $register = function ($connection) {
            if ($connection->getDriverName() !== 'sqlite') {
                return;
            }
            $pdo = $connection->getPdo();
            $fn = fn ($v) => $v === null ? null : mb_strtolower((string) $v);
            method_exists($pdo, 'createFunction')
                ? $pdo->createFunction('ulower', $fn, 1)
                : $pdo->sqliteCreateFunction('ulower', $fn, 1);
        };
        Event::listen(ConnectionEstablished::class, fn ($e) => $register($e->connection));
    }
}
