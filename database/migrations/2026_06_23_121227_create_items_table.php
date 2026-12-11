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
            // pessoa que autorizou a saída
            $table->unsignedInteger('autorizador_codpes')->nullable();
            $table->string('autorizador_nome')->nullable();
            $table->string('autorizador_tipo_documento')->nullable();
            $table->string('autorizador_documento')->nullable();
            // pessoa que entregou ou retirou o item
            $table->unsignedInteger('portador_codpes')->nullable();
            $table->string('portador_nome')->nullable();
            $table->string('portador_tipo_documento')->nullable();
            $table->string('portador_documento')->nullable();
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
