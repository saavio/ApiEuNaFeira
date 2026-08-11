<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('feiras', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('endereco')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('place_id')->nullable()->unique(); // id do Google Places
            $table->timestamps();
        });

        Schema::table('bancas', function (Blueprint $table) {
            $table->foreignId('feira_id')
                ->nullable()
                ->after('user_id')
                ->constrained('feiras')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bancas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('feira_id');
        });
        Schema::dropIfExists('feiras');
    }
};
