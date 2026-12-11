<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    public const TIPOS_DOCUMENTO = ['CPF', 'RG', 'RNE/CRNM', 'Passaporte', 'CNH'];

    // As duas pessoas do registro: prefixo das colunas/campos => título do card.
    // Cada uma tem {prefixo}_codpes, _nome, _tipo_documento e _documento.
    public const PESSOAS = [
        'autorizador' => 'Saída autorizada por',
        'portador' => 'Entregue ou Retirado por',
    ];

    protected $fillable = [
        'origem',
        'destino',
        'autorizador_codpes',
        'autorizador_nome',
        'autorizador_tipo_documento',
        'autorizador_documento',
        'portador_codpes',
        'portador_nome',
        'portador_tipo_documento',
        'portador_documento',
        'observacao',
    ];

    // usuário que cadastrou o registro (gravado no store, não muda nas edições)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // último usuário que editou o registro (null se nunca foi editado)
    public function editadoPor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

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
