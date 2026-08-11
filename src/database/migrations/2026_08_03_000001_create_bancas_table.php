<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('feira');                 // feira/localização
            $table->string('horario')->nullable();
            $table->string('categoria')->nullable(); // o que vende
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bancas');
    }
};
