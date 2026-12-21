@extends('layouts.app')
@section('title', 'Painel por bairro')
@section('main-class', 'report panel-page')
@section('description', 'O que as auditorias publicadas mostram em cada bairro: itens críticos e marcações que continuam abertas.')
@section('content')
    <header class="page-head">
        <p class="eyebrow">Painel público</p>
        <h1 class="display"><span class="line">Painel por bairro</span></h1>
        <p class="lead">Aqui aparecem as auditorias que os grupos mandaram para o relatório da semana. Cada rua conta pela auditoria mais recente.
            Uma marcação fica aberta até uma nova auditoria da mesma rua deixar de marcá-la.</p>
    </header>

    @if ($rows === [])
        <p class="card">Ainda não há auditorias no painel. Quando um grupo mandar a sua para o relatório da semana, o bairro aparece aqui.</p>
    @else
        <ul class="panel-streets">
            @foreach ($rows as $row)
                <li class="card">
                    <h2 class="panel-name"><a href="{{ route('panel.show', $row['key']) }}">{{ $row['name'] }}</a></h2>
                    <p class="meta-row">
                        <span>{{ $row['streets'] }} {{ $row['streets'] === 1 ? 'rua auditada' : 'ruas auditadas' }}</span>
                        <span>{{ $row['open'] }} {{ $row['open'] === 1 ? 'marcação aberta' : 'marcações abertas' }}</span>
                    </p>
                    <ul class="status-counts">
                        <li class="status-count is-{{ $row['critical'] > 0 ? 'critical' : 'good' }}"><strong>{{ $row['critical'] }}</strong>
                            <span>{{ $row['critical'] === 1 ? 'item crítico' : 'itens críticos' }} (somando as ruas)</span></li>
                        @if ($row['oldest'] !== null)
                            <li class="status-count is-attention"><span>mais antiga</span> <strong>{{ $row['oldest'] === 0 ? 'de hoje' : 'há '.\App\Reports\Panel::age($row['oldest']) }}</strong></li>
                        @endif
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif

    <p class="muted panel-note">O local de cada marcação aparece arredondado (uns 100 metros) e só com a data, sem horário.
        Nada aqui identifica quem caminhou.</p>
    <p class="actions"><a href="{{ route('audits.create') }}" class="button primary pill">Fazer uma auditoria <span aria-hidden="true">→</span></a>
        <a href="{{ route('weekly.index') }}" class="button pill ghost">Relatórios da semana para a prefeitura</a></p>
@endsection
