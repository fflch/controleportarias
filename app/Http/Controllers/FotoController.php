<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use Illuminate\Support\Facades\Gate;

class FotoController extends Controller
{
    // Deleta foto individualmente
    public function destroy(Foto $foto)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);
        abort_if($foto->item && ! $foto->item->podeSerEditadoPor(auth()->user()), 403);

        $foto->delete();

        // remover foto também é uma edição do registro
        $foto->item?->forceFill(['updated_by' => auth()->id()])->save();

        return back()->with('alert-success', 'Foto removida com sucesso!');
    }
}
