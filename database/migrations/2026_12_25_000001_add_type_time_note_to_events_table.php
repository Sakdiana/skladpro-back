<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Календарь: вид записи (смена, приёмка, доставка, задача), время и комментарий. Существующие записи сохраняются. */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('type')->default('shift');
            $table->string('time')->default('');
            $table->string('note')->default('');
        });

        // Старые записи: вид определяется по подписи
        DB::table('events')->where('subtitle', 'Водитель')->update(['type' => 'delivery']);
        DB::table('events')->where('subtitle', 'Приёмка')->update(['type' => 'acceptance']);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['type', 'time', 'note']);
        });
    }
};
