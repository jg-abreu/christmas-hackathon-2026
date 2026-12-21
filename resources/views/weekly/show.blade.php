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

    @if ($report->isOpen())
        <p class="notice">Esta semana ainda não terminou. Esta é uma prévia: o relatório sai por e-mail na segunda-feira, {{ $report->end->addDay()->format('d/m') }}, às 9h, com o que estiver aqui no domingo à noite.</p>
    @elseif (! $report->isWorthSending())
        <p class="notice">Nenhuma auditoria nova nesta semana, então este relatório não foi enviado por e-mail.</p>
    @endif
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
                @foreach ($items->groupBy(fn ($i) => $i['whole'] === null ? 'marked' : 'whole') as $kind => $group)
                @if ($kind === 'whole')<p class="muted weekly-kind">Percepção do grupo no trecho todo, sem um local marcado:</p>@endif
                <ol class="points point-cards">
                    @foreach ($group as $item)
                        <li class="sev-{{ $item['severity'] }}">
                            <strong>{{ $item['category'] }}</strong>
                            <span class="tag sev-{{ $item['severity'] }}">{{ $item['whole'] !== null ? $item['whole'] : Point::SEVERITY_LABELS[$item['severity']] }}</span>
                            @if ($item['confirmed'])<span class="tag confirmed">confirmada</span>@endif
                            <p>{{ $item['audit']->area_name }}@if ($item['place'] !== ''), {{ $item['place'] }}@endif</p>
                            @if ($item['note'])<p class="muted">{{ $item['note'] }}</p>@endif
                            <p class="muted">Desde {{ $item['since']->format('d/m/Y') }}{{ $item['days'] > 0 ? ', '.Panel::openFor($item['days'], 'aberto') : '' }}@if ($item['new']) · <strong>novo nesta semana</strong>@endif</p>
                        </li>
                    @endforeach
                </ol>
                @endforeach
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
