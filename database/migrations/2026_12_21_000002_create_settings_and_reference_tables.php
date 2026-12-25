<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Настройки системы, шаблон этикетки — по ключу, значение в JSON
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->default('');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->boolean('main')->default(false);
            $table->string('country')->default('');
            $table->string('inn')->default('');
            $table->string('currency')->default('RUB');
            $table->string('org_type')->default('');
            $table->string('name');
            $table->string('address')->default('');
            $table->longText('facsimile')->nullable();
            $table->longText('signature')->nullable();
            $table->string('bank_name')->default('');
            $table->string('bank_location')->default('');
            $table->string('bik')->default('');
            $table->string('card_number')->default('');
            $table->string('account')->default('');
            $table->string('corr_account')->default('');
            $table->string('kpp')->default('');
            $table->unsignedInteger('invoice_start')->default(1);
            $table->unsignedInteger('act_start')->default(1);
            $table->text('telegram_message')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->timestamps();
        });

        // Товары склада (короба, плёнка, пакеты)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->decimal('height', 10, 2)->default(0);
            $table->decimal('width', 10, 2)->default(0);
            $table->decimal('length', 10, 2)->default(0);
            $table->integer('quantity')->default(0);
            $table->timestamps();
        });

        Schema::create('boxes', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('cell')->default('-');
            $table->boolean('closed')->default(false);
            $table->boolean('generated')->default(false);
            $table->json('items')->nullable();
            $table->unsignedInteger('count')->default(0); // сумма qty по items, для сортировки
            $table->timestamps();
        });

        // Каталог товаров по баркоду (для наполнения коробок)
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('barcode')->unique();
            $table->string('name');
            $table->string('color')->default('');
            $table->string('size')->default('');
            $table->string('article')->default('');
            $table->string('brand')->default('');
            $table->timestamps();
        });

        Schema::create('characteristics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('Оповещение системы');
            $table->text('text');
            $table->dateTime('date');
            $table->boolean('read')->default(false);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('title');
            $table->string('subtitle')->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['events', 'notifications', 'categories', 'characteristics', 'catalog_items', 'boxes', 'products', 'services', 'companies', 'warehouses', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
