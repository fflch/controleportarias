@extends('layouts.app')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3>Registros de Entrada/Saída</h3>
        @canany(['admin', 'portaria'])
        <a href="/itens/create" class="btn btn-primary">
            + Novo Registro
        </a>
        @endcanany
    </div>
    <div class="card-body">
        @if($itens->isEmpty())
            <div class="alert alert-info text-center">
                <h4>Nenhum registro encontrado</h4>
            </div>
        @else
        <div class="table-responsive">
            <table class="table table-hover">
                <thead style="background-color: #002a5e; color: white;">
                    <tr>
                        <th>Origem</th>
                        <th>Destino</th>
                        <th>Saída autorizada por</th>
                        <th>Entregue ou Retirado por</th>
                        <th>Equipamentos</th>
                        <th width="200px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($itens as $item)
                    <tr>
                        <td>{{ $item->origem }}</td>
                        <td>{{ $item->destino }}</td>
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
                        <td class="d-flex">
                            <a href="/itens/{{ $item->id }}" class="btn btn-sm btn-info mr-1">Ver</a>
                            @canany(['admin', 'portaria'])
                                <a href="/itens/{{ $item->id }}/edit" class="btn btn-sm btn-warning mr-1">Editar</a>
                            @endcanany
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