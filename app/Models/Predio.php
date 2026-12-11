<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Prédio da unidade, cadastrado pelo admin. Origem/destino internos apontam para um prédio.
class Predio extends Model
{
    protected $fillable = ['nome'];

    // funcionários atuando no prédio agora
    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    // registros que têm o prédio como origem ou destino
    public function itens()
    {
        return Item::where('origem_predio_id', $this->id)->orWhere('destino_predio_id', $this->id);
    }
}
