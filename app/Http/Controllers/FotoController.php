<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use Illuminate\Support\Facades\Gate;

class FotoController extends Controller
{
    // Deleta foto individualmente
    public function destroy(Foto $foto)
    {
        Gate::authorize('admin');

        $foto->delete();
        return back()->with('alert-success', 'Foto removida com sucesso!');
    }
}
