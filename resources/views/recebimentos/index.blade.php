@extends('layouts.app')
@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="mb-0">A receber{{ $predio ? ' - ' . $predio->nome : '' }}</h3>
    </div>
    <div class="card-body">
        @if(! $predio)
            <div class="alert alert-warning mb-0">
                Escolha no topo da tela o prédio em que você está para ver o que deve chegar nele.
            </div>
        @else
            <form method="GET" action="/receber" class="form-inline mb-3">
                <input type="text" name="busca" class="form-control mr-2 mb-2" style="min-width: 320px;" autofocus
                    value="{{ $busca }}" placeholder="Patrimônio, nº do registro, nome ou NºUSP">
                <button type="submit" class="btn btn-primary mr-2 mb-2"><i class="fas fa-search"></i> Buscar</button>
                @if($busca !== '')
                    <a href="/receber" class="btn btn-outline-secondary mb-2">Limpar</a>
                @endif
            </form>

            @if($itens->isEmpty())
                <div class="alert alert-info text-center mb-0">
                    {{ $busca !== '' ? 'Nenhum registro em trânsito encontrado para essa busca.' : 'Nada em trânsito para este prédio.' }}
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead style="background-color: #002a5e; color: white;">
                        <tr>
                            <th>Nº</th>
                            <th>Saiu de</th>
                            <th>Para</th>
                            <th>Levado por</th>
                            <th>Equipamentos</th>
                            <th>Saída</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($itens as $item)
                        <tr class="{{ $item->atrasado ? 'table-danger' : '' }}">
                            <td>{{ $item->id }}</td>
                            <td>{{ $item->origem_completa }}</td>
                            <td>{{ $item->destino }}</td>
                            <td>{{ $item->portador_nome }}</td>
                            <td>
                                @foreach($item->equipamentos as $equipamento)
                                    <div>{{ $equipamento->patrimonio_formatado ?? 'sem patrimônio' }}
                                        <small class="text-muted">{{ $equipamento->descricao }}</small></div>
                                @endforeach
                            </td>
                            <td>
                                {{ $item->created_at?->format('d/m/Y H:i') }}
                                <small class="d-block {{ $item->atrasado ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                    {{ $item->created_at?->locale('pt_BR')->diffForHumans() }}
                                </small>
                            </td>
                            <td>
                                <a href="/itens/{{ $item->id }}/receber" class="btn btn-sm btn-success">
                                    <i class="fas fa-check"></i> Receber
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        @endif
    </div>
</div>
@endsection
