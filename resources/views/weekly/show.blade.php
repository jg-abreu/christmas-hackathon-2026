@extends('layouts.app')
@use('App\Reports\Panel')
@use('App\Models\Point')
@section('title', 'Relatório da semana de '.$report->period())
@section('main-class', 'report report-page panel-page')
@section('description', 'Relatório semanal da Auditoria Noturna para a prefeitura, semana de '.$report->period().'.')
@section('content')
    <header class="page-head report-head">
        <p class="no-print back-row"><a class="nav" href="{{ route('weekly.index') }}">← todos os relatórios</a></p>
        <p class="print-only print-meta">Auditoria Noturna · {{ route('weekly.show', $report->key()) }}</p>
        <p class="eyebrow">Relatório semanal para a prefeitura</p>
        <h1 class="display"><span class="line">Semana de {{ $report->period() }}</span></h1>
        <p class="meta-row">
            <span>{{ $report->new->count() }} {{ $report->new->count() === 1 ? 'auditoria nova' : 'auditorias novas' }}</span>
            <span>{{ $report->openCount() }} {{ $report->openCount() === 1 ? 'problema em aberto' : 'problemas em aberto' }}</span>
            <span>{{ count($report->neighborhoods) }} {{ count($report->neighborhoods) === 1 ? 'bairro' : 'bairros' }}</span>
        </p>
    </header>

    <p class="muted">Auditorias de segurança noturna feitas a pé por moradores, pelo método da ONU-Habitat e da ONU Mulheres.
        Só entram auditorias publicadas. Os locais estão arredondados (uns 100 metros) e cada problema diz há quantos dias está aberto.</p>

    @if ($report->new->isNotEmpty())
        <section class="report-section">
            <h2>Auditorias da semana</h2>
            <ul class="weekly-audits">
                @foreach ($report->new as $walk)
                    <li><a href="{{ route('audits.report', $walk) }}">{{ $walk->area_name }}</a>
                        <span class="muted">· {{ $walk->neighborhood }} · {{ $walk->walked_at->format('d/m/Y') }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    @forelse ($report->bodies as $entry)
        <section class="report-section weekly-body">
            <h2>{{ $entry['body']['name'] }}</h2>
            @foreach (collect($entry['items'])->groupBy('neighborhood') as $neighborhood => $items)
                <h3>{{ $neighborhood }}</h3>
                <ol class="points point-cards">
                    @foreach ($items as $item)
                        <li class="sev-{{ $item['severity'] }}">
                            <strong>{{ $item['category'] }}</strong>
                            <span class="tag sev-{{ $item['severity'] }}">{{ $item['whole'] !== null ? $item['whole'] : Point::SEVERITY_LABELS[$item['severity']] }}</span>
                            <p>{{ $item['audit']->area_name }}@if ($item['place'] !== ''), {{ $item['place'] }}@endif</p>
                            @if ($item['note'])<p class="muted">{{ $item['note'] }}</p>@endif
                            <p class="muted">Aberto {{ $item['days'] === 0 ? 'desde esta semana' : 'há '.Panel::age($item['days']) }}, desde {{ $item['since']->format('d/m/Y') }}</p>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        </section>
    @empty
        <p class="card">Nenhum problema em aberto no fim desta semana.</p>
    @endforelse

    @if ($report->cleared !== [])
        <section class="report-section">
            <h2>Não marcados de novo</h2>
            <p class="muted">Uma nova auditoria da mesma rua, nesta semana, não marcou estes lugares outra vez. Pode ser que tenham sido resolvidos.</p>
            <ul class="weekly-audits">
                @foreach ($report->cleared as $item)
                    <li>{{ $item['category'] }}: {{ $item['audit']->area_name }}@if ($item['place'] !== ''), {{ $item['place'] }}@endif
                        <span class="muted">· {{ $item['neighborhood'] }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="no-print report-actions">
        <button type="button" class="button primary pill" onclick="window.print()">Imprimir ou salvar em PDF</button>
    </p>
@endsection
