<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    public const TIPOS_DOCUMENTO = ['CPF', 'RG', 'RNE/CRNM', 'Passaporte', 'CNH'];

    protected $fillable = [
        'origem',
        'destino',
        'codpes',
        'nome',
        'tipo_documento',
        'documento',
        'observacao',
    ];

    public function fotos()
    {
        return $this->hasMany(Foto::class);
    }

    public function equipamentos()
    {
        return $this->hasMany(Equipamento::class);
    }

    // primeiro equipamento para a listagem: patrimônio formatado ou, sem ele, a descrição.
    // usa a coleção já carregada (with('equipamentos')), sem nova consulta
    protected function resumoEquipamentos(): Attribute
    {
        return Attribute::make(
            get: function () {
                $primeiro = $this->equipamentos->first();

                return $primeiro?->patrimonio_formatado ?? $primeiro?->descricao;
            },
        );
    }
}
