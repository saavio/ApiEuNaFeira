<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            $table->dateTime('vendida_em')->nullable()->after('total');
        });
        // Preenche registros antigos com o created_at existente.
        DB::statement('UPDATE vendas SET vendida_em = created_at WHERE vendida_em IS NULL');

        Schema::table('venda_itens', function (Blueprint $table) {
            $table->string('unidade')->default('un')->after('nome_produto');
        });
    }

    public function down(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            $table->dropColumn('vendida_em');
        });
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->dropColumn('unidade');
        });
    }
};
