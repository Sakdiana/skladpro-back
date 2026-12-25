<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('settings')->nullable();
            $table->json('fields')->nullable();
            $table->json('stages')->nullable();
            $table->timestamps();
        });

        // Заявки (таблица не называется requests, чтобы не путать с HTTP Request)
        Schema::create('warehouse_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->dateTime('date');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entity')->default('');
            $table->foreignId('type_id')->nullable()->constrained('request_types')->nullOnDelete();
            $table->string('stage')->default('Новая');
            $table->string('time')->default('00:00');
            $table->string('executor')->default('—');
            $table->string('status')->default('active'); // active | archived
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        // Склады маркетплейсов для заявок
        Schema::create('request_warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('marketplace'); // wb | ozon | tk
            $table->boolean('checked')->default(false);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('name');
            $table->string('phone')->default('');
            $table->string('email')->default('');
            $table->string('password')->nullable();
            $table->string('role')->default('');
            $table->string('department')->default('');
            $table->boolean('active')->default(true);
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer');
            $table->string('phone')->default('');
            $table->string('receiver')->default('');
            $table->string('status')->default('new'); // new | work | done | canceled
            $table->string('products')->default('');
            $table->decimal('amount', 12, 2)->default(0);
            $table->dateTime('date');
            $table->text('comment')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        // DBS-доставки
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client')->default('');
            $table->string('address');
            $table->string('recipient')->default('');
            $table->string('phone')->default('');
            $table->string('courier')->default('');
            $table->date('date');
            $table->string('status')->default('new'); // new | transit | delivered
            $table->decimal('cost', 12, 2)->default(0);
            $table->json('extra')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['deliveries', 'crm_orders', 'employees', 'request_warehouses', 'warehouse_requests', 'request_types'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
