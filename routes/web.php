<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\ReplicadoController;

Route::get('/', [IndexController::class, 'index']);

// CRUD Itens (autorização feita nos controllers: admin ou portaria; apagar só admin)
Route::middleware('auth')->group(function () {
    Route::get('/itens', [ItemController::class, 'index']);
    Route::get('/itens/create', [ItemController::class, 'create']);
    Route::post('/itens', [ItemController::class, 'store']);
    Route::get('/itens/{item}', [ItemController::class, 'show']);
    Route::get('/itens/{item}/edit', [ItemController::class, 'edit']);
    Route::patch('/itens/{item}', [ItemController::class, 'update']);
    Route::delete('/itens/{item}', [ItemController::class, 'destroy']);
    Route::delete('/fotos/{foto}', [FotoController::class, 'destroy']); // (views:edit e show)

    // busca no replicado (botões Buscar dos formulários de itens)
    Route::get('/replicado/pessoas', [ReplicadoController::class, 'pessoas']);
    Route::get('/replicado/patrimonios', [ReplicadoController::class, 'patrimonios']);
    Route::get('/replicado/setores', [ReplicadoController::class, 'setores']); // origem/destino
});
