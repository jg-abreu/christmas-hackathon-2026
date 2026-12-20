@extends('layouts.app')
@section('title', 'Concluir auditoria')
@section('main-class', 'form-page')
@section('content')
    <header class="page-head">
        <p class="eyebrow">Passo 3 de 3</p>
        <h1 class="display"><span class="line">Concluir a</span><span class="line accent">auditoria?</span></h1>
    </header>
    <div class="form-card stack">
    <p><strong>{{ $audit->area_name }}</strong> tem
        <strong>{{ $audit->points_count }} {{ $audit->points_count === 1 ? 'ponto marcado' : 'pontos marcados' }}</strong>.</p>
    <p>Depois de concluir, não dá mais para marcar nem apagar pontos. O relatório sai na hora, com a nota e os
        pedidos à prefeitura, e quem tiver o link da auditoria passa a ver os pontos.</p>
    <form action="{{ route('audits.finish', $audit) }}" method="post" class="stack">
        @csrf
        <button type="submit" class="button primary pill">Sim, concluir <span aria-hidden="true">→</span></button>
        <a href="{{ route('audits.show', $audit) }}" class="button pill ghost">Voltar e continuar marcando</a>
    </form>
    </div>
@endsection
