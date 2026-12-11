<?php

namespace App\Providers;

use App\Models\Predio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Uspdev\UspTheme\Events\UspThemeParseKey;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Menu 'predio' (config/laravel-usp-theme.php): mostra o prédio em que o
        // funcionário está e a lista para trocar. Cada opção faz POST em
        // /meu-predio/{id} (ver layouts/app.blade.php).
        Event::listen(function (UspThemeParseKey $event) {
            if (($event->item['key'] ?? null) !== 'predio') {
                return $event->item;
            }

            $user = Auth::user();
            if (! $user || ! Gate::any(['admin', 'portaria'])) {
                return $event->item = []; // sem menu
            }

            $atual = $user->predio;
            $submenu = [['type' => 'header', 'text' => 'Em qual prédio você está?']];
            foreach (Predio::orderBy('nome')->get() as $predio) {
                $marcado = $predio->id === $atual?->id ? '<i class="fas fa-check text-success"></i> ' : '';
                $submenu[] = ['text' => $marcado . e($predio->nome), 'url' => "meu-predio/{$predio->id}"];
            }
            if (Gate::allows('admin')) {
                $submenu[] = ['type' => 'divider'];
                $submenu[] = ['text' => '<i class="fas fa-cog"></i> Cadastrar prédios', 'url' => 'predios'];
            }

            return $event->item = [
                'text' => $atual
                    ? '<i class="fas fa-building"></i> ' . e($atual->nome)
                    : '<span class="text-danger"><i class="fas fa-building"></i> Escolha seu prédio</span>',
                'submenu' => $submenu,
                'align' => 'right',
            ];
        });
    }
}
