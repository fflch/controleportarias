<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\ReplicadoController;
use App\Http\Controllers\PredioController;
use App\Http\Controllers\RecebimentoController;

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
    Route::get('/fotos/{foto}', [FotoController::class, 'show']); // arquivo da imagem
    Route::delete('/fotos/{foto}', [FotoController::class, 'destroy']); // (views:edit e show)

    // chegada no prédio de destino das saídas em trânsito
    Route::get('/receber', [RecebimentoController::class, 'index']);
    Route::get('/itens/{item}/receber', [RecebimentoController::class, 'create']);
    Route::post('/itens/{item}/receber', [RecebimentoController::class, 'store']);

    // prédios (admin) e escolha do prédio pelo funcionário (menu no topo)
    Route::get('/predios', [PredioController::class, 'index']);
    Route::post('/predios', [PredioController::class, 'store']);
    Route::get('/predios/{predio}/edit', [PredioController::class, 'edit']);
    Route::patch('/predios/{predio}', [PredioController::class, 'update']);
    Route::delete('/predios/{predio}', [PredioController::class, 'destroy']);
    Route::post('/meu-predio/{predio}', [PredioController::class, 'escolher']);

    // busca no replicado (botões Buscar dos formulários de itens)
    Route::get('/replicado/pessoas', [ReplicadoController::class, 'pessoas']);
    Route::get('/replicado/patrimonios', [ReplicadoController::class, 'patrimonios']);
    Route::get('/replicado/setores', [ReplicadoController::class, 'setores']); // origem/destino
});
