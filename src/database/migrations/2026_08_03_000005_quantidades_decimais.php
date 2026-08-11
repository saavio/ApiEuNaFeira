<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->decimal('quantidade', 10, 3)->default(0)->change();
            $table->decimal('estoque_minimo', 10, 3)->default(5)->change();
        });

        Schema::table('venda_itens', function (Blueprint $table) {
            $table->decimal('quantidade', 10, 3)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->integer('quantidade')->default(0)->change();
            $table->integer('estoque_minimo')->default(5)->change();
        });

        Schema::table('venda_itens', function (Blueprint $table) {
            $table->integer('quantidade')->default(1)->change();
        });
    }
};
