<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('origem');
            $table->string('destino');
            $table->unsignedInteger('codpes')->nullable();
            $table->string('nome')->nullable();
            $table->string('tipo_documento')->nullable();
            $table->string('documento')->nullable();
            $table->text('observacao')->nullable();
            // quem cadastrou (obrigatório) e quem editou por último (vazio se nunca editado);
            // o banco impede apagar um usuário que aparece em qualquer uma das duas colunas
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
