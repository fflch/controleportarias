<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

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
        'patrimonio',
        'numero_serie',
        'observacao',
    ];

    protected function patrimonio(): Attribute
    {
        return Attribute::make(
            // só dígitos; se não sobrar nenhum, grava null em vez de ''
            set: fn ($value) => $value ? (preg_replace('/\D/', '', $value) ?: null) : $value,
        );
    }

    public function fotos()
    {
        return $this->hasMany(Foto::class);
    }
}
