{{-- Card de uma das pessoas do registro (Item::PESSOAS): NºUSP pela janela "Buscar pessoa"
     ou nome + documento para quem não tem NºUSP. Usado duas vezes em itens/create e itens/edit.
     Parâmetros: $prefixo (autorizador|portador), $tipo (saida|entrada), $item (null no create). --}}
@php
    $titulo = \App\Models\Item::titulosPessoas($tipo)[$prefixo];
    // valor do campo: old() quando volta da validação, senão o salvo no item (edit)
    $valor = fn (string $campo) => old("{$prefixo}_{$campo}", $item?->{"{$prefixo}_{$campo}"});
@endphp
<div class="card mb-3">
    <div class="card-header font-weight-bold d-flex justify-content-between align-items-center">
        <span><i class="fas fa-user mr-1"></i> Pessoa - {{ $titulo }}:</span>
        <button type="button" class="btn btn-sm btn-outline-primary abrir-busca-pessoa"
            data-toggle="modal" data-target="#modal-busca-pessoa"
            data-alvo="{{ $prefixo }}" data-titulo="{{ $titulo }}">
            <i class="fas fa-search"></i> Buscar pessoa
        </button>
    </div>
    <div class="card-body pb-0">
        <div class="mb-3">
            <label class="form-label" for="{{ $prefixo }}_codpes">NºUSP</label>
            <div class="form-row">
                <div class="col-md-4">
                    {{-- somente leitura: preenchido apenas pela janela "Buscar pessoa" --}}
                    <input type="text" class="form-control" name="{{ $prefixo }}_codpes" id="{{ $prefixo }}_codpes"
                        autocomplete="off" readonly value="{{ $valor('codpes') }}">
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-outline-secondary limpar-pessoa" data-alvo="{{ $prefixo }}"
                        title="Limpar NºUSP e nome">
                        <i class="fas fa-times"></i> Limpar
                    </button>
                </div>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="{{ $prefixo }}_nome">Nome</label>
            <input type="text" class="form-control" name="{{ $prefixo }}_nome" id="{{ $prefixo }}_nome" value="{{ $valor('nome') }}">
        </div>
        <div class="mb-3">
            <label class="form-label" for="{{ $prefixo }}_tipo_documento">Tipo do Documento</label>
            <div class="form-row">
                <div class="col-md-4">
                    <select class="form-control" name="{{ $prefixo }}_tipo_documento" id="{{ $prefixo }}_tipo_documento">
                        <option value="">Selecione...</option>
                        @foreach(\App\Models\Item::TIPOS_DOCUMENTO as $tipoDocumento)
                            <option value="{{ $tipoDocumento }}" @selected($valor('tipo_documento') === $tipoDocumento)>{{ $tipoDocumento }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="{{ $prefixo }}_documento">Documento</label>
            <input type="text" class="form-control" name="{{ $prefixo }}_documento" id="{{ $prefixo }}_documento" value="{{ $valor('documento') }}">
        </div>
    </div>
</div>
