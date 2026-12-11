<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Prédios (cadastro manual pelo admin) e o prédio em que cada funcionário está
// atuando, escolhido por ele no topo da tela.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predios', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // apagar um prédio só tira a escolha dos usuários que estavam nele
            $table->foreignId('predio_id')->nullable()->constrained('predios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('predio_id');
        });

        Schema::dropIfExists('predios');
    }
};
