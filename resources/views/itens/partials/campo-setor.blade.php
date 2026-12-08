{{-- Campo origem/destino com Select2: a pessoa escolhe um setor do replicado ou digita outro texto.
     A lista de setores é carregada por /replicado/setores (ver select-setor-js).
     Parâmetros: $campo (name/id), $label, $valor (valor atual). --}}
<div class="mb-3">
    <label class="form-label" for="{{ $campo }}">{{ $label }}</label>
    <select class="form-control select-setor" name="{{ $campo }}" id="{{ $campo }}">
        <option value=""></option>
        @if(filled($valor))
            <option value="{{ $valor }}" selected>{{ $valor }}</option>
        @endif
    </select>
</div>
