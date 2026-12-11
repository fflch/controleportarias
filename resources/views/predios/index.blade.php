@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-header"><h3 class="mb-0">Prédios</h3></div>
            <div class="card-body">
                <form method="POST" action="/predios" class="form-inline mb-3">
                    @csrf
                    <input type="text" name="nome" class="form-control mr-2 mb-2 flex-grow-1" maxlength="255"
                        value="{{ old('nome') }}" placeholder="Nome do prédio" required>
                    <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-plus"></i> Cadastrar</button>
                </form>

                @if($predios->isEmpty())
                    <div class="alert alert-info mb-0">Nenhum prédio cadastrado.</div>
                @else
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr><th>Nome</th><th>Funcionários nele agora</th><th style="width: 170px;"></th></tr>
                    </thead>
                    <tbody>
                        @foreach($predios as $predio)
                        <tr>
                            <td>{{ $predio->nome }}</td>
                            <td>{{ $predio->usuarios_count }}</td>
                            <td class="d-flex">
                                <a href="/predios/{{ $predio->id }}/edit" class="btn btn-sm btn-warning mr-1">Editar</a>
                                <form action="/predios/{{ $predio->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Remover o prédio?')">Apagar</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
