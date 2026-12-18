@extends('layouts.app')
@section('title', 'Concluir auditoria')
@section('content')
    <h1>Concluir a auditoria?</h1>
    <p><strong>{{ $audit->area_name }}</strong> tem
        <strong>{{ $audit->points_count }} {{ $audit->points_count === 1 ? 'ponto marcado' : 'pontos marcados' }}</strong>.</p>
    <p>Depois de concluir, não dá mais para marcar nem apagar pontos. A nota, o relatório e os pedidos à prefeitura
        ficam prontos, e quem tiver o link da auditoria passa a ver os pontos.</p>
    <form action="{{ route('audits.finish', $audit) }}" method="post" class="stack">
        @csrf
        <button type="submit" class="button primary">Sim, concluir</button>
        <a href="{{ route('audits.show', $audit) }}" class="button">Voltar e continuar marcando</a>
    </form>
@endsection
