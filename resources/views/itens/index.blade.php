@extends('layouts.app')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3>Registros de Entrada/Saída</h3>
        @canany(['admin', 'portaria'])
        <div>
            <a href="/itens/create?tipo=saida" class="btn btn-primary">
                <i class="fas fa-sign-out-alt"></i> Registrar saída
            </a>
            <a href="/itens/create?tipo=entrada" class="btn btn-outline-primary">
                <i class="fas fa-sign-in-alt"></i> Entrada externa
            </a>
        </div>
        @endcanany
    </div>
    <div class="card-body">
        {{-- abas mantêm o período escolhido --}}
        @php($periodo = array_filter(['data_inicio' => $dataInicio, 'data_fim' => $dataFim]))
        <ul class="nav nav-pills mb-3">
            @foreach($filtros as $chave => $rotulo)
                <li class="nav-item">
                    <a class="nav-link {{ $filtro === $chave ? 'active' : '' }}" href="/itens?{{ http_build_query(['filtro' => $chave] + $periodo) }}">{{ $rotulo }}</a>
                </li>
            @endforeach
        </ul>

        {{-- período pela data do registro; mantém a aba escolhida --}}
        <form method="GET" action="/itens" class="form-inline mb-3">
            <input type="hidden" name="filtro" value="{{ $filtro }}">
            <label class="mr-2 mb-2" for="data_inicio">Registrados de</label>
            <input type="date" class="form-control mr-2 mb-2" name="data_inicio" id="data_inicio" value="{{ $dataInicio }}">
            <label class="mr-2 mb-2" for="data_fim">até</label>
            <input type="date" class="form-control mr-2 mb-2" name="data_fim" id="data_fim" value="{{ $dataFim }}">
            <button type="submit" class="btn btn-primary mr-2 mb-2"><i class="fas fa-filter"></i> Filtrar</button>
            @if($periodo)
                <a href="/itens?filtro={{ $filtro }}" class="btn btn-outline-secondary mb-2">Limpar datas</a>
            @endif
        </form>
        @if($itens->isEmpty())
            <div class="alert alert-info text-center">
                <h4>Nenhum registro encontrado</h4>
            </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover">
                <thead style="background-color: #002a5e; color: white;">
                    <tr>
                        <th>Nº</th>
                        <th>Situação</th>
                        <th>Origem</th>
                        <th>Destino</th>
                        @foreach(\App\Models\Item::PESSOAS as $titulo)
                            <th>{{ $titulo }}</th>
                        @endforeach
                        <th>Equipamentos</th>
                        <th>Data</th>
                        <th width="200px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($itens as $item)
                    <tr class="{{ $item->atrasado ? 'table-danger' : '' }}" @if($item->atrasado) title="Em trânsito há mais de {{ \App\Models\Item::HORAS_ALERTA_TRANSITO }} horas" @endif>
                        <td>{{ $item->id }}</td>
                        <td>
                            <span class="badge badge-{{ \App\Models\Item::STATUS[$item->status][1] }}">{{ \App\Models\Item::STATUS[$item->status][0] }}</span>
                            @if($item->com_divergencia)
                                <span class="badge badge-danger">Com divergência</span>
                            @endif
                        </td>
                        <td>{{ $item->origem_completa }}</td>
                        <td>{{ $item->destino_completo }}</td>
                        @foreach(array_keys(\App\Models\Item::PESSOAS) as $p)
                        <td>
                            {{ $item->{"{$p}_nome"} }}
                            @if($item->{"{$p}_codpes"})
                                <small class="text-muted d-block">{{ $item->{"{$p}_codpes"} }}</small>
                            @endif
                        </td>
                        @endforeach
                        {{-- primeiro patrimônio (ou descrição) e quantos equipamentos a mais --}}
                        <td>
                            {{ $item->resumo_equipamentos }}
                            @if($item->equipamentos->count() > 1)
                                <span class="badge badge-secondary" title="{{ $item->equipamentos->count() }} equipamentos">+{{ $item->equipamentos->count() - 1 }}</span>
                            @endif
                        </td>
                        <td>{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="d-flex">
                            <a href="/itens/{{ $item->id }}" class="btn btn-sm btn-info mr-1">Ver</a>
                            @if($item->podeSerEditadoPor(auth()->user()))
                                <a href="/itens/{{ $item->id }}/edit" class="btn btn-sm btn-warning mr-1">Editar</a>
                            @endif
                            @can('admin')
                                <form action="/itens/{{ $item->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza?')">Apagar</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
