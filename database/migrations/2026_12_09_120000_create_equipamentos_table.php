<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Equipamentos de um registro (item), uma linha por bem.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('patrimonio')->nullable(); // só dígitos; vazio para bem sem plaqueta
            $table->string('numero_serie')->nullable();
            $table->string('descricao')->nullable(); // marca/modelo do replicado ou texto digitado
            // conferência na chegada: null = não conferido, true = chegou, false = não chegou
            $table->boolean('recebido')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipamentos');
    }
};
