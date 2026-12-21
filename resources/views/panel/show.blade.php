@extends('layouts.app')
@use('App\Reports\Assessment')
@use('App\Reports\Panel')
@section('title', 'Painel · '.$name)
@section('main-class', 'report panel-page')
@section('description', 'O que as auditorias publicadas mostram em '.$name.': o estado de cada rua e as marcações abertas.')
@section('content')
    <header class="page-head">
        <p class="back-row"><a class="nav" href="{{ route('panel.index') }}">← todos os bairros</a></p>
        <p class="eyebrow">Painel por bairro</p>
        <h1 class="display"><span class="line">{{ $name }}</span></h1>
        <p class="meta-row">
            <span>{{ $streets->count() }} {{ $streets->count() === 1 ? 'rua auditada' : 'ruas auditadas' }}</span>
            <span>{{ $open->count() }} {{ $open->count() === 1 ? 'marcação aberta' : 'marcações abertas' }}</span>
        </p>
    </header>

    <section class="report-section">
        <h2>Ruas</h2>
        <ul class="panel-streets">
            @foreach ($streets as $s)
                <li class="card">
                    <h3><a href="{{ route('audits.report', $s['audit']) }}">{{ $s['audit']->area_name }}</a></h3>
                    <p class="muted">Última auditoria em {{ $s['audit']->walked_at->format('d/m/Y') }}</p>
                    <ul class="status-counts">
                        @foreach ([Assessment::CRITICAL, Assessment::ATTENTION, Assessment::GOOD] as $status)
                            @php($n = $s['assessment']->count($status))
                            <li class="status-count is-{{ $status }}"><strong>{{ $n }}</strong> <span>{{ Assessment::countLabel($status, $n) }}</span></li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </section>

    @php($located = $open->values()->map(fn ($m, $i) => $m['point']->hasCoordinates() ? [
        'number' => $i + 1, 'lat' => round($m['point']->latitude, 3), 'lon' => round($m['point']->longitude, 3),
        'severity' => $m['point']->severity,
        'label' => $checklist->has($m['point']->category) ? $checklist->category($m['point']->category)['name'] : $m['point']->category,
    ] : null)->filter()->values())
    @if ($located->isNotEmpty())
        <section class="report-section">
            <h2>Mapa</h2>
            <div id="map" class="map" hidden role="region" data-points='@json($located)'
                 aria-label="Mapa com {{ $located->count() }} {{ $located->count() === 1 ? 'marcação aberta' : 'marcações abertas' }}, local arredondado. A lista abaixo tem as mesmas marcações."></div>
            <p class="muted map-legend">Cinza: incomoda. Amarelo: preocupa. Vermelho: evito passar. Local arredondado (uns 100 metros).</p>
        </section>
    @endif

    <section class="report-section">
        <h2>Marcações abertas</h2>
        @if ($open->isEmpty())
            <p class="card">Nenhuma marcação aberta neste bairro.</p>
        @else
            <p class="muted">As mais antigas primeiro. Uma marcação fica aberta enquanto a última auditoria da rua ainda a tem.</p>
            <ol class="points point-cards">
                @foreach ($open as $m)
                    @php($p = $m['point'])
                    <li class="sev-{{ $p->severity }}">
                        @include('audits._point', ['p' => $p, 'coordinates' => 'approx'])
                        <p class="muted">{{ $m['audit']->area_name }} · aberta {{ $m['days'] === 0 ? 'desde hoje' : 'há '.Panel::age($m['days']) }}, desde {{ $m['since']->format('d/m/Y') }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endsection
@push('scripts')
    @if ($located->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
        <script src="{{ asset('js/map.js') }}" defer></script>
    @endif
@endpush
