<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Um registro (item) passa a ter vários equipamentos: patrimônio e série saem de
// `items` e vão para `equipamentos`, uma linha por bem.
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
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipamentos');
    }
};
