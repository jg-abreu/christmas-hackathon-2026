@extends('layouts.app')
@use('App\Reports\Score')
@section('title', 'Relatório · '.$audit->area_name)
@section('main-class', 'report report-page')
@section('content')
    <header class="page-head report-head">
        <p class="no-print back-row"><a class="nav" href="{{ route('audits.show', $audit) }}">← voltar à auditoria</a></p>
        @if (session('finished'))
            <p class="notice no-print" role="status">Auditoria concluída. Para publicar ou refazer no mês que vem, use o link de edição,
                que fica na <a href="{{ route('audits.show', $audit) }}">página da auditoria</a>.</p>
        @endif
        <p class="eyebrow">Relatório · {{ $audit->isRoute() ? 'relato de trajeto' : 'auditoria em grupo' }}</p>
        <h1 class="display"><span class="line">{{ $audit->area_name }}</span></h1>
        @php($pointCount = $audit->points->count())
        <p class="meta-row">
            <span>{{ $audit->walked_at->format('d/m/Y H:i') }}</span>
            @unless ($audit->isRoute())<span>{{ $audit->participants }} pessoas</span>@endunless
            <span>{{ $pointCount }} {{ $pointCount === 1 ? 'marcação' : 'marcações' }}</span>
            <span>{{ count($requests) }} {{ count($requests) === 1 ? 'pedido' : 'pedidos' }}</span>
        </p>
    </header>

    <section class="card overall score-hero" aria-labelledby="overall-title">
        <div class="gauge" style="--score: {{ $score->overall * 10 }}">
            <svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                <circle class="gauge-track" cx="60" cy="60" r="52"/>
                <circle class="gauge-fill" cx="60" cy="60" r="52"/>
            </svg>
            <p class="big">{{ Score::format($score->overall) }}</p>
        </div>
        <div class="score-text">
            <h2 id="overall-title">Nota geral</h2>
            <p>De 0 a 10, onde 10 quer dizer que nenhum problema foi encontrado.</p>
            <p class="verdict"><strong>{{ $score->verdict() }}</strong></p>
            @if ($worst = $score->worst())
                <p class="muted">Pior critério: {{ $worst['name'] }}, {{ Score::format($worst['score']) }} de 10.</p>
            @endif
        </div>
    </section>

    @if ($comparison)
        <section class="card comparison report-section">
            <h2>Antes e depois</h2>
            <p>Esta é uma nova auditoria da mesma área. A
                <a href="{{ route('audits.report', $comparison->previous) }}">anterior</a> foi feita em
                {{ $comparison->previous->walked_at->format('d/m/Y') }}.</p>
            <p class="change">Nota geral: <strong>{{ Score::format($comparison->before->overall) }}</strong> →
                <strong>{{ Score::format($comparison->after->overall) }}</strong>
                <span class="delta {{ $comparison->overallChange() > 0 ? 'up' : ($comparison->overallChange() < 0 ? 'down' : '') }}">({{ $comparison->overallChange() > 0 ? '+' : '' }}{{ Score::format($comparison->overallChange()) }})</span></p>
            <table class="scores">
                @php($feltBoth = $comparison->previous->ratings && $audit->ratings)
                <thead><tr><th scope="col">Critério</th><th scope="col">Antes</th><th scope="col">Agora</th><th scope="col">Mudança</th></tr></thead>
                <tbody>
                @foreach ($comparison->criteria as $c)
                    <tr>
                        <th scope="row">{{ $c['name'] }}</th>
                        <td>{{ Score::format($c['before']) }}</td>
                        <td>{{ Score::format($c['after']) }}</td>
                        <td class="delta {{ $c['change'] > 0 ? 'up' : ($c['change'] < 0 ? 'down' : '') }}">{{ $c['change'] > 0 ? '+' : '' }}{{ Score::format($c['change']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if ($feltBoth)
                <h3>O que o grupo achou</h3>
                <ul class="felt-list">
                    @foreach ($comparison->criteria as $c)
                        @php($was = $comparison->previous->rating($c['id']))
                        @php($now = $audit->rating($c['id']))
                        <li><span>{{ $c['name'] }}</span>
                            <span class="felt-change {{ $was && $now ? ($now < $was ? 'up' : ($now > $was ? 'down' : '')) : '' }}">{{ $checklist->ratingLabel($c['id'], $was) ?? '–' }} → {{ $checklist->ratingLabel($c['id'], $now) ?? '–' }}</span></li>
                    @endforeach
                </ul>
            @endif
            @if ($comparison->previous->points->isEmpty())
                <p class="muted">A auditoria anterior não tinha marcações.</p>
            @else
                @php($total = $comparison->previous->points->count())
                <p>{{ $comparison->seenAgain }} de {{ $total }} {{ $total === 1 ? 'problema da auditoria anterior foi encontrado' : 'problemas da auditoria anterior foram encontrados' }} de novo.</p>
                @if ($comparison->notFoundAgain->isNotEmpty())
                    <h3>Não encontrados desta vez</h3>
                    <p class="muted">Ninguém marcou de novo estes problemas, no mesmo critério e a até
                        {{ \App\Reports\Comparison::MATCH_METERS }} metros ou com a mesma referência. Talvez tenham sido
                        resolvidos. Confira no local antes de dar o pedido como atendido.</p>
                    <ol class="points point-cards">
                        @foreach ($comparison->notFoundAgain as $p)
                            <li class="sev-{{ $p->severity }}">@include('audits._point', ['p' => $p, 'confirmation' => null])</li>
                        @endforeach
                    </ol>
                @endif
            @endif
        </section>
    @endif

    <section class="report-section">
        <h2>Nota por critério</h2>
        <ul class="criteria-grid">
            @foreach ($score->criteria as $c)
                <li class="criterion {{ $c['score'] < 5 ? 'is-low' : ($c['score'] < 8 ? 'is-mid' : '') }}">
                    <span class="criterion-icon">@include('partials.category-icon', ['key' => $c['id']])</span>
                    <span class="criterion-name">{{ $c['name'] }}</span>
                    <span class="criterion-score"><strong>{{ Score::format($c['score']) }}</strong><span class="sr-only"> de 10</span></span>
                    <span class="bar" aria-hidden="true"><span style="width: {{ $c['score'] * 10 }}%"></span></span>
                    <span class="criterion-problems">{{ $c['problems'] === 0 ? 'nenhum problema' : $c['problems'].' '.($c['problems'] === 1 ? 'problema' : 'problemas') }}</span>
                    @if ($felt = $checklist->ratingLabel($c['id'], $audit->rating($c['id'])))
                        <span class="felt"><span class="dot dot-{{ $audit->rating($c['id']) }}" aria-hidden="true"></span>O grupo achou: <strong>{{ $felt }}</strong></span>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="muted">Cada critério começa em 10 e perde 1, 2 ou 3,5 pontos por problema, conforme a gravidade
            (1, 2 ou 3). A nota geral é a média dos critérios.
            @if ($audit->ratings) "O grupo achou" é a resposta que o grupo deu para cada item ao concluir. Ela não entra na nota. @endif</p>
    </section>

    @if (count($requests) > 0)
        <section class="report-section">
            <h2>Pedidos à prefeitura</h2>
            <p class="muted no-print">Há um pedido para cada setor da prefeitura que pode resolver. Copie o texto e envie pelo canal
                indicado: o aplicativo não manda nada sozinho.</p>
            @foreach ($requests as $i => $r)
                <article class="card request">
                    <header class="request-head">
                        <span class="request-number" aria-hidden="true">{{ $i + 1 }}</span>
                        <div>
                            <h3>{{ $r->body['name'] }}</h3>
                            <p class="muted">Enviar por: {{ $r->body['channel'] }}</p>
                        </div>
                    </header>
                    <textarea readonly rows="10" id="request-{{ $i }}" aria-label="Texto do pedido">{{ $r->text }}</textarea>
                    <pre class="print-only">{{ $r->text }}</pre>
                    <button type="button" class="button pill no-print copy" data-target="request-{{ $i }}" hidden>Copiar texto</button>
                </article>
            @endforeach
        </section>
    @else
        <p class="card">Nenhum problema marcado: não há pedidos a fazer.</p>
    @endif

    @php($located = $audit->points->values()->map(fn ($p, $i) => $p->hasCoordinates() ? [
        'number' => $i + 1, 'lat' => $p->latitude, 'lon' => $p->longitude, 'severity' => $p->severity,
        'label' => $checklist->has($p->category) ? $checklist->category($p->category)['name'] : $p->category,
    ] : null)->filter()->values())
    @if ($located->isNotEmpty())
        <section class="report-section">
            <h2>Mapa</h2>
            <div id="map" class="map" hidden role="img" data-points='@json($located)'
                 aria-label="Mapa com {{ $located->count() }} {{ $located->count() === 1 ? 'marcação' : 'marcações' }} por GPS. A lista abaixo tem as mesmas marcações."></div>
            <p class="muted map-legend">Cinza: gravidade 1. Amarelo: gravidade 2. Vermelho: gravidade 3. Toque numa marcação para ver qual é.</p>
        </section>
    @endif

    <section class="report-section">
        <h2>Marcações</h2>
        @if ($audit->points->isNotEmpty())
            @php($n = $audit->points->count())
            <p class="muted">{{ $confirmation->count() }} de {{ $n }} {{ $n === 1 ? 'marcação' : 'marcações' }} {{ $confirmation->count() === 1 ? 'confirmada' : 'confirmadas' }}.
                Uma marcação é confirmada quando outra auditoria concluída marcou o mesmo problema no mesmo lugar (até
                {{ \App\Reports\Confirmation::CONFIRM_METERS }} metros, ou com a mesma referência numa reauditoria). Valem a
                auditoria anterior desta área, as que refizeram esta e as auditorias publicadas.</p>
        @endif
        <ol class="points point-cards">
            @foreach ($audit->points as $p)
                <li class="sev-{{ $p->severity }}">@include('audits._point', ['p' => $p, 'confirmation' => $confirmation])</li>
            @endforeach
        </ol>
    </section>

    <p class="no-print report-actions">
        <button type="button" class="button primary pill" onclick="window.print()">Imprimir ou salvar em PDF</button>
    </p>
@endsection
@push('scripts')
    <script src="{{ asset('js/copy.js') }}" defer></script>
    @if ($located->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
        <script src="{{ asset('js/map.js') }}" defer></script>
    @endif
@endpush
