@extends('layouts.admin')
@section('content')
<div class="content">
    <div class="panel panel-default">
        <div class="panel-heading">Fichas eliminadas anteriormente</div>
        <div class="panel-body">
            <a href="{{ route('admin.drivers.index') }}" class="btn btn-default">Voltar à lista</a>
            <p>A recuperação mantém a ficha inativa e preserva o histórico. Verifique a empresa e o número da ficha.</p>
            <table class="table table-striped">
                <thead><tr><th>ID</th><th>Motorista</th><th>Empresa</th><th>Eliminada em</th><th>Ação</th></tr></thead>
                <tbody>
                @forelse($drivers as $driver)
                    <tr>
                        <td>{{ $driver->id }}</td>
                        <td>{{ $driver->name }}</td>
                        <td>{{ $driver->company->name ?? '—' }}</td>
                        <td>{{ $driver->deleted_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.drivers.restore', $driver->id) }}"
                                  onsubmit="return confirm('Recuperar a ficha #{{ $driver->id }} como inativa?')">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-primary btn-sm">Recuperar como inativo</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Não há fichas eliminadas.</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $drivers->links() }}
        </div>
    </div>
</div>
@endsection
