<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('country')->default('');
            $table->string('inn')->default('');
            $table->string('org_type')->default('');
            $table->string('name');
            $table->string('email')->default('');
            $table->string('address')->default('');
            $table->string('phone')->default('');
            $table->string('password')->nullable(); // пароль для входа клиента (хэш)
            $table->json('director')->nullable();
            $table->json('schemes')->nullable();
            $table->string('markup')->default('');
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('storage_service')->default('');
            $table->boolean('has_bank')->default(false);
            $table->string('bank_name')->default('');
            $table->string('bank_location')->default('');
            $table->string('bik')->default('');
            $table->string('ogrnip')->default('');
            $table->string('account')->default('');
            $table->string('corr_account')->default('');
            $table->boolean('wb')->default(false);
            $table->boolean('ozon')->default(false);
            $table->boolean('telegram')->default(false);
            $table->json('partners')->nullable();
            $table->json('integrations')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        Schema::create('client_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('article')->default('');
            $table->string('category')->default('');
            $table->string('color')->default('');
            $table->string('barcode')->default('')->index();
            $table->string('marketplace')->default('Wildberries');
            $table->string('size')->default('');
            $table->integer('qty')->default(0);
            $table->string('status')->default('active');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('discount_price', 12, 2)->default(0);
            $table->decimal('fbs_price', 12, 2)->default(0);
            $table->decimal('fbs_cost', 12, 2)->default(0);
            $table->string('weight')->default('');
            $table->string('width')->default('');
            $table->string('length')->default('');
            $table->string('height')->default('');
            $table->json('characteristics')->nullable();
            $table->json('images')->nullable();
            $table->json('extra')->nullable();
            $table->timestamps();
        });

        // Продукты с маркетплейсов, которые нужно привязать к карточкам
        Schema::create('link_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->default('cloth');
            $table->string('barcode')->default('');
            $table->string('article')->default('');
            $table->string('marketplace')->default('Wildberries');
            $table->boolean('linked')->default(false);
            $table->timestamps();
        });

        // Рассылка клиентам в телеграм-бот
        Schema::create('client_messages', function (Blueprint $table) {
            $table->id();
            $table->string('author');
            $table->dateTime('date');
            $table->text('text');
            $table->timestamps();
        });

        // Остатки на складе
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('barcode')->default('');
            $table->string('article')->default('');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client')->default('');
            $table->string('cell')->default('-');
            $table->string('status')->default('arrival'); // arrival | departure
            $table->string('box')->default('');
            $table->string('resource')->default('');
            $table->integer('qty')->default(0);
            $table->dateTime('date');
            $table->boolean('nominal')->default(false);
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // Счёт | Акт | Накладная | Договор
            $table->string('number');
            $table->date('date');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->default('done'); // paid | unpaid | done
            $table->json('extra')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['documents', 'stock_items', 'client_messages', 'link_products', 'client_products', 'clients'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
