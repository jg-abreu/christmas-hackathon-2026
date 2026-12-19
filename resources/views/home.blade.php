@extends('layouts.app')
@section('title', 'Início')
@section('content')
    <section class="intro">
        <h1>Caminhe pela rua à noite e transforme o que encontrar em pedidos à prefeitura.</h1>
        <p>Rua escura, esquina cega, ponto de ônibus isolado: marque cada problema no celular, numa caminhada em grupo
            ou no trajeto que você já faz. No fim, o app calcula uma nota para a área e escreve o pedido para cada
            órgão responsável. Meses depois, refaça a auditoria e veja o que mudou.</p>
        <a href="{{ route('audits.create') }}" class="button primary">Nova auditoria</a>
        @if (\App\Support\Demo::enabled() && \App\Support\Demo::entry())
            <a href="{{ route('demo') }}" class="button">Ver um exemplo (dados fictícios)</a>
        @endif
    </section>

    <section>
        <h2>Privacidade</h2>
        <p>As auditorias não ficam listadas em lugar nenhum. Só quem tem o link vê, e só quem tem o link de edição
            muda alguma coisa. Os pontos aparecem depois que a caminhada é concluída, nunca durante.</p>
    </section>
@endsection
